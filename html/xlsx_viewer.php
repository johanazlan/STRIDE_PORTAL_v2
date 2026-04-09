<?php
// xlsx_viewer.php
// Usage: xlsx_viewer.php?file=yourfile.xlsx

session_start();
require 'include/protected.php';
require 'vendor/autoload.php';
require_once __DIR__ . '/config/config.php';

$filename = basename($_GET['file'] ?? '');
// $fullpath = "/var/www/s1.zone82.com/elims/$filename";
$fullpath = ELIMS_BASE . '/' . $filename;

// Allow only .xlsx / .xls
if (!preg_match('/\.(xlsx|xls)$/i', $filename)) {
    http_response_code(403);
    exit('Forbidden.');
}

// Must exist
if (!file_exists($fullpath)) {
    http_response_code(404);
    exit('File not found.'); 
}

use PhpOffice\PhpSpreadsheet\IOFactory;

// Load workbook
try {
    $spreadsheet = IOFactory::load($fullpath);
} catch (Throwable $e) {
    http_response_code(500);
    exit('Gagal membuka fail Excel.');
}

// Optional: pick first sheet
$spreadsheet->setActiveSheetIndex(0);

// Render as HTML
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="ms">
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($filename) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; padding: 16px; background:#fafafa; }
  .sheet-wrapper { overflow:auto; background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:12px; }
  table { border-collapse: collapse; width: 100%; }
  th, td { border: 1px solid #e5e7eb; padding: 6px 8px; vertical-align: top; }
  th { background: #f3f4f6; }
  caption { text-align:left; font-weight:600; margin-bottom:8px; }
</style>
</head>
<body>
<div class="sheet-wrapper">
<?php
// Writer 'Html' will emit full table markup for the workbook
$writer = IOFactory::createWriter($spreadsheet, 'Html');
$writer->save('php://output');
?>
</div>
</body>
</html>
