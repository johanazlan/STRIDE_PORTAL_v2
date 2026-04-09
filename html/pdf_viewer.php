<?php
// pdf_viewer.php
// Example usage: pdf_viewer.php?file=STRIDE_INV_2025_daf59_6888bdad78ac2.pdf
session_start();
require 'include/protected.php';
require_once __DIR__ . '/config/config.php';

// 1. Only allow files from your elims folder and block directory traversal
$filename = basename($_GET['file'] ?? ''); // This removes ../ etc.
// $fullpath = "/var/www/s1.zone82.com/elims/$filename";
$fullpath = ELIMS_BASE . '/' . $filename;

// 2. Extra security: only allow .pdf files
if (!preg_match('/\.pdf$/i', $filename)) {
    http_response_code(403);
    die('Forbidden.');
}

// 3. File must exist
if (!file_exists($fullpath)) {
    http_response_code(404);
    die('File not found.');
}

// 4. Send headers and the file (as PDF for view/inline)
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . filesize($fullpath));
readfile($fullpath);
exit;
?>
