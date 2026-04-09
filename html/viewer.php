<?php
require_once __DIR__ . '/config/config.php';

// Ambil URL penuh dari parameter 'file'
$file_input = $_GET['file'] ?? '';

if (empty($file_input)) {
    die("No file specified.");
}

// 1. Tukar URL kepada Path Server
// Kita buang bahagian domain (BASE_URL + /uploads/)
// Contoh: https://stride.sistem2u.my/uploads/123.pdf -> 123.pdf
$relative_path = str_replace(BASE_URL . '/uploads/', '', $file_input);

// 2. Gabungkan dengan UPLOADS_BASE server kau
$full_path = UPLOADS_BASE . '/' . ltrim($relative_path, '/');

// 3. Security check: Pastikan file wujud
if (file_exists($full_path) && is_file($full_path)) {
    $mime = mime_content_type($full_path);
    
    // Set header supaya browser tahu ini PDF
    header("Content-Type: $mime");
    header("Content-Disposition: inline; filename=\"" . basename($full_path) . "\"");
    header("Content-Length: " . filesize($full_path));
    
    // Baca file dan hantar ke browser
    readfile($full_path);
    exit;
} else {
    // Debug: Uncomment baris bawah ni kalau nak tengok path mana yang dia cari
    // echo "Debug Path: " . $full_path; 
    echo "File not found!";
}