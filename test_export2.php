<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// List all files in docx
$zip = new ZipArchive;
$zip->open(__DIR__ . '/test_output.docx');
$files = [];
for ($i = 0; $i < $zip->numFiles; $i++) {
    $files[] = $zip->getNameIndex($i);
}
echo implode("\n", $files) . "\n\n";

// Extract numbering.xml if it exists
if (in_array('word/numbering.xml', $files)) {
    $xml = $zip->getFromName('word/numbering.xml');
    file_put_contents(__DIR__ . '/numbering.xml', $xml);
    echo "numbering.xml saved\n";
} else {
    echo "no numbering.xml found\n";
}

// Extract word/_rels/document.xml.rels
if (in_array('word/_rels/document.xml.rels', $files)) {
    $xml = $zip->getFromName('word/_rels/document.xml.rels');
    file_put_contents(__DIR__ . '/document.xml.rels', $xml);
    echo "document.xml.rels saved\n";
}

$zip->close();
