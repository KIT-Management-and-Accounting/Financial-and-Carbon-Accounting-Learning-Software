<?php
session_start();
require_once 'auth_guard.php';

header('Content-Type: application/json; charset=UTF-8');

function respondJson(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function columnIndexFromReference(string $reference): int {
    preg_match('/[A-Z]+/i', $reference, $matches);
    $letters = strtoupper($matches[0] ?? 'A');
    $index = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $index = $index * 26 + ord($letters[$i]) - 64;
    }
    return max(0, $index - 1);
}

function loadXmlFromZip(ZipArchive $zip, string $path): ?SimpleXMLElement {
    $content = $zip->getFromName($path);
    if ($content === false) return null;

    $previous = libxml_use_internal_errors(true);
    $xml = simplexml_load_string($content);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return $xml instanceof SimpleXMLElement ? $xml : null;
}

function readTextNodes(SimpleXMLElement $node): string {
    $node->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $parts = $node->xpath('.//x:t') ?: [];
    return implode('', array_map(static fn($part) => (string) $part, $parts));
}

function readSharedStrings(ZipArchive $zip): array {
    $xml = loadXmlFromZip($zip, 'xl/sharedStrings.xml');
    if (!$xml) return [];

    $xml->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $items = $xml->xpath('//x:si') ?: [];
    return array_map('readTextNodes', $items);
}

function firstWorksheetPath(ZipArchive $zip): ?string {
    if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
        return 'xl/worksheets/sheet1.xml';
    }

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (is_string($name) && preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
            return $name;
        }
    }

    return null;
}

function readCellValue(SimpleXMLElement $cell, array $sharedStrings): string {
    $attributes = $cell->attributes();
    $type = (string) ($attributes['t'] ?? '');

    if ($type === 'inlineStr') {
        return readTextNodes($cell);
    }

    $cell->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $valueNodes = $cell->xpath('x:v');
    $rawValue = isset($valueNodes[0]) ? (string) $valueNodes[0] : '';

    if ($type === 's') {
        $index = (int) $rawValue;
        return $sharedStrings[$index] ?? '';
    }

    return $rawValue;
}

function readWorksheetRows(ZipArchive $zip, string $sheetPath, array $sharedStrings): array {
    $xml = loadXmlFromZip($zip, $sheetPath);
    if (!$xml) return [];

    $xml->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $rowNodes = $xml->xpath('//x:row') ?: [];
    $rows = [];

    foreach ($rowNodes as $rowNode) {
        $rowAttributes = $rowNode->attributes();
        $rowNumber = max(1, (int) ($rowAttributes['r'] ?? (count($rows) + 1)));
        $row = $rows[$rowNumber - 1] ?? [];

        $rowNode->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $cells = $rowNode->xpath('x:c') ?: [];
        foreach ($cells as $cell) {
            $cellAttributes = $cell->attributes();
            $reference = (string) ($cellAttributes['r'] ?? 'A' . $rowNumber);
            $row[columnIndexFromReference($reference)] = readCellValue($cell, $sharedStrings);
        }

        $rows[$rowNumber - 1] = $row;
    }

    ksort($rows);
    return array_values(array_map(static function ($row) {
        if (!$row) return [];
        $maxColumn = max(array_keys($row));
        $normalized = [];
        for ($i = 0; $i <= $maxColumn; $i++) {
            $normalized[$i] = $row[$i] ?? '';
        }
        return $normalized;
    }, $rows));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(['status' => 'error', 'message' => 'Upload an XLSX file.'], 405);
}

if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    respondJson(['status' => 'error', 'message' => 'No Excel file uploaded.'], 400);
}

$file = $_FILES['file'];
$extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
if ($extension !== 'xlsx') {
    respondJson(['status' => 'error', 'message' => 'Please upload an .xlsx file.'], 400);
}

$zip = new ZipArchive();
if ($zip->open($file['tmp_name']) !== true) {
    respondJson(['status' => 'error', 'message' => 'Could not read this Excel file.'], 400);
}

$sheetPath = firstWorksheetPath($zip);
if (!$sheetPath) {
    $zip->close();
    respondJson(['status' => 'error', 'message' => 'No worksheet found in this file.'], 400);
}

$rows = readWorksheetRows($zip, $sheetPath, readSharedStrings($zip));
$zip->close();

if (!$rows) {
    respondJson(['status' => 'error', 'message' => 'The worksheet is empty.'], 400);
}

respondJson(['status' => 'success', 'rows' => $rows]);
