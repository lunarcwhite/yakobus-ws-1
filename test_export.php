<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\PanduanOrangTua;
use App\Services\PanduanOrangTuaWordExporter;
use PhpOffice\PhpWord\IOFactory;

$draft = PanduanOrangTua::orderBy('id', 'desc')->first();
if (!$draft) {
    echo "No draft found\n";
    exit;
}
echo "Draft ID: " . $draft->id . "\n";
echo "Config Keys: " . implode(', ', array_keys($draft->konten_json ?? [])) . "\n";

try {
    $config = $draft->konten_json;
    $phpWord = PanduanOrangTuaWordExporter::export($config, 'SMA');
    $writer = IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save(__DIR__ . '/test_output.docx');
    echo "Generated test_output.docx\n";

    // Unzip and extract document.xml
    $zip = new ZipArchive;
    if ($zip->open(__DIR__ . '/test_output.docx') === TRUE) {
        $xmlContent = $zip->getFromName('word/document.xml');
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xmlContent);
        file_put_contents(__DIR__ . '/document.xml', $dom->saveXML());
        echo "Saved document.xml\n";
        $zip->close();
    }

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
