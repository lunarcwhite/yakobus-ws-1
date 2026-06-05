<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\PanduanOrangTua;
use App\Services\PanduanOrangTuaWordExporter;
use PhpOffice\PhpWord\IOFactory;

// Delete old file to force fresh generation
@unlink(__DIR__ . '/test_output.docx');

$draft = PanduanOrangTua::find(3);
if (!$draft) {
    echo "Draft not found\n";
    exit;
}

try {
    $config = $draft->konten_json;
    $phpWord = PanduanOrangTuaWordExporter::export($config, 'SMA');
    $writer = IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save(__DIR__ . '/test_output.docx');
    echo "Generated test_output.docx\n";

    // Extract all xml files and validate + check for empty numId
    $zip = new ZipArchive;
    $zip->open(__DIR__ . '/test_output.docx');
    
    $allValid = true;
    $issues = [];
    
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (preg_match('/\.(xml|rels)$/i', $name)) {
            $content = $zip->getFromIndex($i);
            
            // Validate XML
            $dom = new DOMDocument;
            libxml_use_internal_errors(true);
            if (!$dom->loadXML($content)) {
                $allValid = false;
                $issues[] = "INVALID XML in $name:";
                foreach (libxml_get_errors() as $err) {
                    $issues[] = "  [{$err->line}] {$err->message}";
                }
                libxml_clear_errors();
            }
            
            // Check for empty numId (a known cause of Word rejection)
            if (preg_match('/numId w:val=""/', $content)) {
                $allValid = false;
                $issues[] = "EMPTY numId found in $name";
            }
            
            // Save key files
            if (in_array($name, ['word/document.xml', 'word/numbering.xml', '[Content_Types].xml'])) {
                $saveName = str_replace('/', '_', $name);
                file_put_contents(__DIR__ . '/' . $saveName, $content);
                echo "Saved $saveName\n";
            }
        }
    }
    $zip->close();
    
    if ($allValid) {
        echo "All XML files are valid and no empty numId found!\n";
    } else {
        echo "ISSUES FOUND:\n";
        echo implode("\n", $issues) . "\n";
    }

} catch (\Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
