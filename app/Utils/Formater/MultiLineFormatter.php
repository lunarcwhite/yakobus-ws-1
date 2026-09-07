<?php

namespace App\Utils\Formater;

class MultiLineFormatter
{
    /**
     * Parse text into discrete items based on recurring delimiters
     * (semicolons, newlines, numbered lists, lettered lists, bullet points).
     *
     * @param string|null $text
     * @return array<int, string>
     */
    public static function parse(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [];
        }

        $text = trim($text);
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);

        // 1. Semicolon delimiter (e.g. "Item 1; Item 2; Item 3")
        if (str_contains($normalized, ';')) {
            $parts = preg_split('/;(?:\s*\n)?\s*/u', $normalized);
            $items = [];
            foreach ($parts as $p) {
                $trimmed = trim($p);
                if ($trimmed !== '') {
                    // Split further if segment contains internal newlines
                    $subParts = preg_split('/\n+/u', $trimmed);
                    foreach ($subParts as $sp) {
                        $spt = trim($sp);
                        if ($spt !== '') {
                            $items[] = $spt;
                        }
                    }
                }
            }
            if (count($items) > 1) {
                return $items;
            }
        }

        // 2. Newline delimiter (Enter)
        if (str_contains($normalized, "\n")) {
            $lines = preg_split('/\n+/u', $normalized);
            $items = [];
            foreach ($lines as $line) {
                $l = trim($line);
                if ($l !== '') {
                    $items[] = $l;
                }
            }
            if (count($items) > 1) {
                return $items;
            }
        }

        // 3. Single-line numbered list (e.g. "1. Item 2. Item", "1) Item 2) Item", "(1) Item (2) Item")
        if (preg_match_all('/(?<=^|\s)(?:\(?\d+[\.\)]|\(\d+\))\s+(?!\d)/u', $normalized, $matches, PREG_OFFSET_CAPTURE)) {
            if (count($matches[0]) >= 2) {
                $offsets = $matches[0];
                $items = [];
                for ($i = 0; $i < count($offsets); $i++) {
                    $start = $offsets[$i][1];
                    $end = ($i + 1 < count($offsets)) ? $offsets[$i + 1][1] : strlen($normalized);
                    $part = trim(substr($normalized, $start, $end - $start));
                    if ($part !== '') {
                        $items[] = $part;
                    }
                }
                if (count($items) > 1) {
                    return $items;
                }
            }
        }

        // 4. Single-line lettered list (e.g. "a. Item b. Item", "a) Item b) Item", "(a) Item (b) Item")
        if (preg_match_all('/(?<=^|\s)(?:\(?[a-zA-Z][\.\)]|\([a-zA-Z]\))\s+/u', $normalized, $matches, PREG_OFFSET_CAPTURE)) {
            if (count($matches[0]) >= 2) {
                $offsets = $matches[0];
                $items = [];
                for ($i = 0; $i < count($offsets); $i++) {
                    $start = $offsets[$i][1];
                    $end = ($i + 1 < count($offsets)) ? $offsets[$i + 1][1] : strlen($normalized);
                    $part = trim(substr($normalized, $start, $end - $start));
                    if ($part !== '') {
                        $items[] = $part;
                    }
                }
                if (count($items) > 1) {
                    return $items;
                }
            }
        }

        // 5. Single-line bullet list (e.g. "• Item 1 • Item 2", "- Item 1 - Item 2")
        if (preg_match_all('/(?<=^|\s)[•\-\*]\s+/u', $normalized, $matches, PREG_OFFSET_CAPTURE)) {
            if (count($matches[0]) >= 2) {
                $offsets = $matches[0];
                $items = [];
                for ($i = 0; $i < count($offsets); $i++) {
                    $start = $offsets[$i][1];
                    $end = ($i + 1 < count($offsets)) ? $offsets[$i + 1][1] : strlen($normalized);
                    $part = trim(substr($normalized, $start, $end - $start));
                    if ($part !== '') {
                        $items[] = $part;
                    }
                }
                if (count($items) > 1) {
                    return $items;
                }
            }
        }

        // Default: Single string item
        return [$text];
    }
}
