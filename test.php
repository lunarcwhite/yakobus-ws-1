<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$draft = \App\Models\PanduanOrangTua::latest()->first();
echo "Before DB: " . json_encode($draft->konten_json['customSectionTitles'] ?? 'MISSING') . "\n";
$config = $draft->konten_json;
if (!is_array($config)) $config = [];
if (!isset($config['customSectionTitles']) || !is_array($config['customSectionTitles'])) {
    $config['customSectionTitles'] = [];
}
$config['customSectionTitles']['test_key'] = 'Test Title';
$draft->konten_json = $config;
$draft->save();

$draft->refresh();
echo "After DB: " . json_encode($draft->konten_json['customSectionTitles'] ?? 'MISSING') . "\n";
