<?php
require __DIR__ . '/vendor/autoload.php';

// Read the generated document.xml and find where the empty numId occurs
$content = file_get_contents(__DIR__ . '/word_document.xml');

// Find all w:numId occurrences and their values
preg_match_all('/<w:numId\s+w:val="([^"]*)"/', $content, $matches);
echo "All numId values found:\n";
$empty_count = 0;
$non_empty_values = [];
foreach ($matches[1] as $val) {
    if ($val === '') {
        $empty_count++;
    } else {
        $non_empty_values[] = $val;
    }
}
echo "Empty numId count: $empty_count\n";
echo "Non-empty numId values: " . implode(', ', array_unique($non_empty_values)) . "\n\n";

// Find the context around the first empty numId
$pos = strpos($content, 'w:numId w:val=""');
if ($pos !== false) {
    $snippet = substr($content, max(0, $pos - 300), 600);
    echo "Context around first empty numId:\n";
    echo htmlspecialchars($snippet) . "\n";
}
