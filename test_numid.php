<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Style\ListItem as ListItemStyle;

// Minimal test with addListItemRun
$phpWord = new PhpWord();
$section = $phpWord->addSection();

// Test 1: addListItemRun with integer type constant
$run = $section->addListItemRun(0, ListItemStyle::TYPE_NUMBER);
$run->addText('Item 1 (TYPE_NUMBER constant)');
echo "addListItemRun with TYPE_NUMBER: numId = " . $run->getStyle()->getNumId() . "\n";

$run2 = $section->addListItemRun(0, ListItemStyle::TYPE_BULLET_FILLED);
$run2->addText('Item 2 (TYPE_BULLET_FILLED constant)');
echo "addListItemRun with TYPE_BULLET_FILLED: numId = " . $run2->getStyle()->getNumId() . "\n";

// Test 2: addListItem with integer type constant  
$item = $section->addListItem('Item 3 (addListItem TYPE_NUMBER)', 0, null, ListItemStyle::TYPE_NUMBER);
echo "addListItem with TYPE_NUMBER: numId = " . $item->getStyle()->getNumId() . "\n";

$writer = IOFactory::createWriter($phpWord, 'Word2007');
$writer->save(__DIR__ . '/test_min.docx');
echo "Saved test_min.docx\n";

// Validate
$zip = new ZipArchive;
$zip->open(__DIR__ . '/test_min.docx');
$xml = $zip->getFromName('word/document.xml');
$zip->close();

if (preg_match('/numId w:val=""/', $xml)) {
    echo "ISSUE: Empty numId found!\n";
} else {
    echo "OK: No empty numId\n";
}
file_put_contents(__DIR__ . '/test_min_doc.xml', $xml);
