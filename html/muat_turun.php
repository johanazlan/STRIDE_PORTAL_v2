<?php
session_start();
include 'include/protected.php';
require_once __DIR__ . '/config/config.php';
$file = $_GET['file'] ?? '';

// $baseDir = '/var/www/s1.zone82.com/uploads/pll_lampiran/';
$baseDir = UPLOADS_BASE . '/pll_lampiran/';
// Sanitize & validate filename (prevent path traversal)
$file = basename($file);
$fullPath = $baseDir . $file;

if (!file_exists($fullPath)) {
    http_response_code(404);
    die("File tidak dijumpai.");
}

$mime = mime_content_type($fullPath);
header('Content-Description: File Transfer');
header("Content-Type: $mime");
header('Content-Disposition: inline; filename="' . $file . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($fullPath));

readfile($fullPath);
exit;
