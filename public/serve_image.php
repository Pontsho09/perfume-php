<?php
/**
 * Test image serving via PHP
 */
$file = $_GET['file'] ?? '';

if (!$file) {
    http_response_code(400);
    echo "No file specified";
    exit;
}

// Sanitize - only allow specific pattern
if (!preg_match('#^products/[a-zA-Z0-9_]+\.(png|jpg|jpeg|gif|webp)$#', $file)) {
    http_response_code(400);
    echo "Invalid file path";
    exit;
}

$filePath = __DIR__ . '/../uploads/' . $file;

if (!file_exists($filePath)) {
    http_response_code(404);
    echo "File not found: $filePath";
    exit;
}

// Serve the file
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $filePath);
finfo_close($finfo);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
