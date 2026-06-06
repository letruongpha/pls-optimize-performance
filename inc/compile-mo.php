<?php
/**
 * Simple PO to MO compiler
 */

$languages_dir = __DIR__ . '/../languages';
$po_files = glob($languages_dir . '/*.po');

if (empty($po_files)) {
    die("No .po files found in $languages_dir\n");
}

foreach ($po_files as $input) {
    $output = str_replace('.po', '.mo', $input);
    echo "Processing " . basename($input) . "...\n";

    $po_content = file_get_contents($input);
    $lines = explode("\n", $po_content);

    $entries = [];
    $current_msgid = null;
    $current_msgstr = null;
    $state = null; // 'id' or 'str'

    foreach ($lines as $line) {
        $line = trim($line);

        // Handle multiline strings (basic support)
        if (preg_match('/^"(.*)"$/', $line, $matches)) {
            if ($state === 'id') {
                $current_msgid .= $matches[1];
            } elseif ($state === 'str') {
                $current_msgstr .= $matches[1];
            }
            continue;
        }

        if (preg_match('/^msgid "(.*)"$/', $line, $matches)) {
            // Save previous
            if ($current_msgid !== null && $current_msgstr !== null) {
                $entries[$current_msgid] = $current_msgstr;
            }
            $current_msgid = $matches[1];
            $current_msgstr = null;
            $state = 'id';
        } elseif (preg_match('/^msgstr "(.*)"$/', $line, $matches)) {
            $current_msgstr = $matches[1];
            $state = 'str';
        }
    }
    // Save last
    if ($current_msgid !== null && $current_msgstr !== null) {
        $entries[$current_msgid] = $current_msgstr;
    }

    // Filter empty translations
    $entries = array_filter($entries, function($val, $key) {
        return $key !== "" && $val !== "";
    }, ARRAY_FILTER_USE_BOTH);

    // Sort entries (required for MO)
    ksort($entries);

    $count = count($entries);
    echo "Compiling $count strings...\n";

    // MO Header
    // Magic number: 0x950412de
    // Revision: 0
    // Count strings: $count
    // Offset of original strings table: 28 (header size 7*4)
    // Offset of translation strings table: 28 + $count * 8
    // Size of hash table: 0
    // Offset of hash table: 28 + $count * 16

    $header_size = 28;
    $table_size = $count * 8; // 8 bytes per entry (length, offset)
    $originals_offset = $header_size;
    $translations_offset = $header_size + $table_size;

    // Calculate offsets for string data
    $string_data_offset = $translations_offset + $table_size;

    $originals_table = '';
    $translations_table = '';
    $originals_data = '';
    $translations_data = '';

    $current_data_offset = $string_data_offset;

    // First pass for originals
    foreach ($entries as $original => $translation) {
        // Original
        $len = strlen($original);
        $originals_table .= pack('LL', $len, $current_data_offset);
        $originals_data .= $original . "\0";
        $current_data_offset += $len + 1;
    }

    // Second pass for translations
    foreach ($entries as $original => $translation) {
        // Translation
        $len = strlen($translation);
        $translations_table .= pack('LL', $len, $current_data_offset);
        $translations_data .= $translation . "\0";
        $current_data_offset += $len + 1;
    }

    // Build file content
    $output_data = '';
    $output_data .= pack('L', 0x950412de); // Magic
    $output_data .= pack('L', 0); // Revision
    $output_data .= pack('L', $count); // Count
    $output_data .= pack('L', $originals_offset); // Originals Table Offset
    $output_data .= pack('L', $translations_offset); // Translations Table Offset
    $output_data .= pack('L', 0); // Hash Table Size
    $output_data .= pack('L', $string_data_offset); // Hash Table Offset

    $output_data .= $originals_table;
    $output_data .= $translations_table;
    $output_data .= $originals_data;
    $output_data .= $translations_data;

    if (file_put_contents($output, $output_data)) {
        echo "MO file generated successfully: " . basename($output) . "\n";
    } else {
        echo "Failed to write MO file: " . basename($output) . "\n";
    }
    echo "----------------------------------------\n";
}
