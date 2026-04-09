<?php
declare(strict_types=1);

/**
 * proses_laporan_sistem_pdf.php
 * - Generate DOCX using PhpWord
 * - Convert DOCX -> PDF using LibreOffice (soffice)
 * - Stream PDF to browser
 *
 * Compatibility: avoids TblWidth class (older PhpWord)
 */

// ✅ Start buffer early to avoid accidental output (whitespace/BOM) breaking headers
if (ob_get_level() === 0) {
    ob_start();
}

session_start();

require_once __DIR__ . '/include/protected.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/functions/functions.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\Style\Table;

// ===============================
// Hardening: elak leak error ke browser (important untuk ModSecurity)
// ===============================
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    error_log('[REPORT_PDF_EXCEPTION] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Internal Server Error";
    exit;
});

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    // Ignore warnings masa cleanup
    if ($severity === E_WARNING) {
        if (str_contains($message, 'unlink(') ||
            str_contains($message, 'rmdir(') ||
            str_contains($message, 'mkdir(')) {
            return true;
        }
    }

    // Notice/deprecated jangan bunuh proses
    if ($severity === E_NOTICE || $severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        return true;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

// ===============================
// Request guards
// ===============================
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (!function_exists('verifyCSRFToken')) {
    throw new RuntimeException('verifyCSRFToken() not found (check require paths).');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Bad Request');
}
unset($_SESSION['csrf_token']);

$conn = getDbConnection();

// ===============================
// INPUT
// ===============================
$tajuk       = (string)filter_input(INPUT_POST, "report_title", FILTER_SANITIZE_SPECIAL_CHARS);
$startdate   = (string)filter_input(INPUT_POST, "date_from", FILTER_SANITIZE_SPECIAL_CHARS);
$enddate     = (string)filter_input(INPUT_POST, "date_to", FILTER_SANITIZE_SPECIAL_CHARS);
$bahagian_id = (string)filter_input(INPUT_POST, "bahagian_id", FILTER_SANITIZE_SPECIAL_CHARS);
$jenis_ujian_id = (string)filter_input(INPUT_POST, "jenis_ujian_id", FILTER_SANITIZE_SPECIAL_CHARS);
$jenis_aktiviti_lain_id = (string)filter_input(INPUT_POST, "jenis_aktiviti_lain_id", FILTER_SANITIZE_SPECIAL_CHARS);



// Convert dd-mm-yyyy -> yyyy-mm-dd
function to_sql_date(string $date): ?string {
    $d = DateTime::createFromFormat('d-m-Y', $date);
    return $d ? $d->format('Y-m-d') : null;
}

$start_sql = to_sql_date($startdate);
$end_sql   = to_sql_date($enddate);

if ($end_sql < $start_sql) {
    http_response_code(400);
    exit('Tarikh tamat tidak boleh kurang daripada tarikh mula.');
}



if (!$start_sql || !$end_sql) {
    http_response_code(400);
    exit('Invalid date');
}

// Nama bahagian
$bahagian = '';
if ($bahagian_id !== '' && $bahagian_id !== '0') {
    $sqlBahagian = "SELECT nama FROM lookup_bahagian_pengguna WHERE id = ?";
    $stmtBahagian = $conn->prepare($sqlBahagian);
    $stmtBahagian->bind_param("i", $bahagian_id);
    $stmtBahagian->execute();
    $resBahagian = $stmtBahagian->get_result();
    $rowBahagian = $resBahagian->fetch_assoc();
    $bahagian = strtoupper($rowBahagian['nama'] ?? '');
}

$jenis_ujian = '';
if ($tajuk === 'report1' && $jenis_ujian_id !== '' && $jenis_ujian_id !== '0') {
    $sqlJenisUjian = "SELECT nama FROM lookup_jenis_ujian WHERE id = ?";
    $stmtJenisUjian = $conn->prepare($sqlJenisUjian);
    $stmtJenisUjian->bind_param("i", $jenis_ujian_id);
    $stmtJenisUjian->execute();
    $resJenisUjian = $stmtJenisUjian->get_result();
    $rowJenisUjian = $resJenisUjian->fetch_assoc();
    $jenis_ujian = strtoupper($rowJenisUjian['nama'] ?? '');
}

$jenis_aktiviti_lain = '';
if ($tajuk === 'report2' && $jenis_aktiviti_lain_id !== '' && $jenis_aktiviti_lain_id !== '0') {
    $sqlJenisAktivitiLain = "SELECT nama FROM lookup_jenis_perkhidmatan_lain WHERE id = ?";
    $stmtJenisAktivitiLain = $conn->prepare($sqlJenisAktivitiLain);
    $stmtJenisAktivitiLain->bind_param("i", $jenis_aktiviti_lain_id);
    $stmtJenisAktivitiLain->execute();
    $resJenisAktivitiLain = $stmtJenisAktivitiLain->get_result();
    $rowJenisAktivitiLain = $resJenisAktivitiLain->fetch_assoc();
    $jenis_aktiviti_lain = strtoupper($rowJenisAktivitiLain['nama'] ?? '');
}

// ===============================
// Helpers
// ===============================
function xmlSafe($text): string
{
    if ($text === null) return '';
    $text = (string)$text;

    $text = str_replace(["\r\n", "\r"], "\n", $text);

    if (function_exists('mb_check_encoding') && !mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8', 'auto');
    }

    $text = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $text);
    $text = htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');

    return $text;
}

function rmTree(string $dir): void
{
    if (!is_dir($dir)) return;
    $items = @scandir($dir);
    if ($items === false) return;

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $item;

        if (is_dir($path)) {
            rmTree($path);
            @rmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

function convertDocxToPdf(string $docxPath): string
{
    if (!file_exists($docxPath) || filesize($docxPath) === 0) {
        throw new RuntimeException("DOCX not found/empty: {$docxPath}");
    }

    $outDir = dirname($docxPath);
    $base   = pathinfo($docxPath, PATHINFO_FILENAME);

    $expected1 = $outDir . DIRECTORY_SEPARATOR . $base . '.pdf';
    $expected2 = $outDir . DIRECTORY_SEPARATOR . $base . '.PDF';

    // LibreOffice profile (wajib writable)
    $profileDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lo_profile_' . bin2hex(random_bytes(4));
    if (!mkdir($profileDir, 0700, true) && !is_dir($profileDir)) {
        throw new RuntimeException("Failed to create LO profile dir: {$profileDir}");
    }
    $profileUri = 'file://' . $profileDir;

    $soffice = '/usr/bin/soffice';
    if (!is_executable($soffice)) {
        $soffice = 'soffice';
    }

    $cmd = sprintf(
        '%s --headless --nologo --nolockcheck --nodefault --nofirststartwizard ' .
        '--norestore -env:UserInstallation=%s --convert-to pdf --outdir %s %s 2>&1',
        escapeshellcmd($soffice),
        escapeshellarg($profileUri),
        escapeshellarg($outDir),
        escapeshellarg($docxPath)
    );

    $output = shell_exec($cmd);

    // Cleanup profile dir (recursive)
    rmTree($profileDir);

    if (file_exists($expected1) && filesize($expected1) > 0) return $expected1;
    if (file_exists($expected2) && filesize($expected2) > 0) return $expected2;

    // Fallback: match base.*
    $matches = glob($outDir . DIRECTORY_SEPARATOR . $base . '.p*') ?: [];
    foreach ($matches as $m) {
        if (is_file($m) && preg_match('/\.pdf$/i', $m) && filesize($m) > 0) {
            return $m;
        }
    }

    // Last resort: newest PDF in outDir in last 10s
    $allPdf = glob($outDir . DIRECTORY_SEPARATOR . '*.pdf') ?: [];
    usort($allPdf, function($a, $b) { return @filemtime($b) <=> @filemtime($a); });
    foreach ($allPdf as $p) {
        if (is_file($p) && filesize($p) > 0 && (time() - (int)@filemtime($p) <= 10)) {
            return $p;
        }
    }

    throw new RuntimeException(
        "DOCX->PDF failed. CMD: {$cmd} | Output: " . ($output ?? '')
    );
}

/**
 * Generate report (DOCX) and convert to PDF (LibreOffice), then stream download.
 * opt['output'] = 'pdf'|'docx'
 * opt['orientation'] = 'portrait'|'landscape' (default landscape)
 */
function outputWordReportStrideStyle(array $opt): void
{
    @ini_set('zlib.output_compression', '0');
    @ini_set('output_buffering', '0');
    @ini_set('implicit_flush', '1');

    // ✅ no stray output
    while (ob_get_level() > 0) { @ob_end_clean(); }

    $headers   = (!empty($opt['headers']) && is_array($opt['headers'])) ? $opt['headers'] : [];
    $rows      = (!empty($opt['rows']) && is_array($opt['rows'])) ? $opt['rows'] : [];
    $colWidths = (!empty($opt['colWidths']) && is_array($opt['colWidths'])) ? $opt['colWidths'] : [];

    $numericCols = (!empty($opt['numericCols']) && is_array($opt['numericCols'])) ? $opt['numericCols'] : [];
    $moneyCols   = (!empty($opt['moneyCols']) && is_array($opt['moneyCols'])) ? $opt['moneyCols'] : [];
    $noDataText  = $opt['noDataText'] ?? 'No data found for selected date range.';
    $currencyPrefix = $opt['currencyPrefix'] ?? 'RM ';
    $outputType  = strtolower((string)($opt['output'] ?? 'pdf'));

    // ✅ default landscape to avoid cut-off
    $orientation = strtolower((string)($opt['orientation'] ?? 'landscape'));
    $isLandscape = ($orientation !== 'portrait');

    // margins (cm)
    $marginLeftCm   = (float)($opt['marginLeftCm']   ?? 1.0);
    $marginRightCm  = (float)($opt['marginRightCm']  ?? 1.0);
    $marginTopCm    = (float)($opt['marginTopCm']    ?? 1.2);
    $marginBottomCm = (float)($opt['marginBottomCm'] ?? 1.2);

    // compute usable width
    $pageWidthCm   = $isLandscape ? 29.7 : 21.0; // A4
    $usableWidthCm = $pageWidthCm - ($marginLeftCm + $marginRightCm);
    $usableWidthTw = Converter::cmToTwip($usableWidthCm);

    // Compatibility (older PhpWord):
    // - layout fixed: use string 'fixed'
    // - width unit: use 'dxa' (twips)
    $layoutFixed = 'fixed';
    $widthUnit   = 'dxa';

    if (empty($colWidths) && !empty($headers)) {
        $colWidths = array_fill(0, count($headers), (int)floor($usableWidthTw / max(1, count($headers))));
    }

    // ✅ scale col widths to fit exactly inside printable area
    if (!empty($headers)) {
        $colCount = count($headers);

        if (count($colWidths) !== $colCount) {
            $colWidths = array_fill(0, $colCount, (int)floor($usableWidthTw / max(1, $colCount)));
        }

        $sum = array_sum($colWidths);
        if ($sum <= 0) {
            $colWidths = array_fill(0, $colCount, (int)floor($usableWidthTw / max(1, $colCount)));
            $sum = array_sum($colWidths);
        }

        $scale = $usableWidthTw / $sum;

        $colWidths = array_map(function ($w) use ($scale) {
            $nw = (int)floor(((int)$w) * $scale);
            return max(600, $nw); // minimum
        }, $colWidths);
    }

    $formatCell = function ($val, int $colIndex) use ($moneyCols, $numericCols, $currencyPrefix): string {
        if ($val === null) return '';
        if (is_bool($val)) return $val ? '1' : '0';

        $s = trim((string)$val);
        if ($s === '' || strtolower($s) === 'null') return '';

        if (in_array($colIndex, $moneyCols, true)) {
            $n = str_replace([',', ' '], '', $s);
            if (is_numeric($n)) return $currencyPrefix . number_format((float)$n, 2, '.', ',');
            if (stripos($s, 'RM') === 0) return $s;
            return $currencyPrefix . $s;
        }

        if (in_array($colIndex, $numericCols, true)) {
            $n = str_replace([',', ' '], '', $s);
            if (is_numeric($n)) {
                if ((string)(int)$n === (string)$n || preg_match('/^\d+$/', $n)) {
                    return number_format((int)$n, 0, '.', ',');
                }
                return number_format((float)$n, 2, '.', ',');
            }
        }

        return $s;
    };

    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    $phpWord->setDefaultFontName('Liberation Sans');
    $phpWord->setDefaultFontSize(10);

    $section = $phpWord->addSection([
        'paperSize'    => 'A4',
        'orientation'  => $isLandscape ? 'landscape' : 'portrait',
        'marginTop'    => Converter::cmToTwip($marginTopCm),
        'marginBottom' => Converter::cmToTwip($marginBottomCm),
        'marginLeft'   => Converter::cmToTwip($marginLeftCm),
        'marginRight'  => Converter::cmToTwip($marginRightCm),
    ]);

    // tighter paragraphs (cleaner PDF)
    $paraCenterTight = ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'spaceBefore' => 0, 'lineHeight' => 1.0];
    $paraLeftTight   = ['alignment' => Jc::LEFT,   'spaceAfter' => 0, 'spaceBefore' => 0, 'lineHeight' => 1.0];
    $paraRightTight  = ['alignment' => Jc::RIGHT,  'spaceAfter' => 0, 'spaceBefore' => 0, 'lineHeight' => 1.0];

    // ===============================
    // HEADER (logo + org lines)
    // ===============================
    $header = $section->addHeader();

    $headerTable = $header->addTable([
        'borderSize'  => 8,
        'borderColor' => '666666',
        'cellMargin'  => 80,
        'alignment'   => JcTable::CENTER,
        'layout'      => $layoutFixed,
        'width'       => $usableWidthTw,
        'unit'        => $widthUnit,
    ]);

    $headerTable->addRow(Converter::cmToTwip(2.0));

    $logoW = Converter::cmToTwip(3.2);
    $logoCell = $headerTable->addCell($logoW, ['valign' => 'center']);
    if (!empty($opt['logoPath']) && file_exists($opt['logoPath'])) {
        $logoCell->addImage($opt['logoPath'], [
            'height' => 50,
            'wrappingStyle' => 'inline',
            'alignment' => Jc::CENTER,
        ]);
    }

    $orgCellW = max(Converter::cmToTwip(5.0), $usableWidthTw - $logoW);
    $orgCell = $headerTable->addCell($orgCellW, ['valign' => 'center']);
    $orgFont = ['bold' => true, 'size' => 10, 'color' => '999999'];

    if (!empty($opt['orgLines']) && is_array($opt['orgLines'])) {
        foreach ($opt['orgLines'] as $line) {
            $orgCell->addText(xmlSafe($line), $orgFont, $paraCenterTight);
        }
    }

    // small gap after header
    $header->addText(' ', ['size' => 1], ['spaceAfter' => 90]);

    // ===============================
    // BODY heading
    // ===============================
    $section->addTextBreak(1);
  //  $section->addText(xmlSafe($opt['reportHeading1'] ?? ''), ['bold' => true, 'size' => 11], ['alignment' => Jc::LEFT, 'spaceAfter' => 80]);
    $section->addText(xmlSafe($opt['reportHeading2'] ?? ''), ['bold' => true, 'size' => 11], ['alignment' => Jc::LEFT, 'spaceAfter' => 160]);

    // ===============================
    // TABLE (fixed layout + width)
    // ===============================
    $tableStyleName = 'ReportTable';

    $phpWord->addTableStyle($tableStyleName, [
        'borderSize'  => 10,
        'borderColor' => '000000',
        'cellMargin'  => 80,
        'alignment'   => JcTable::CENTER,
        'layout'      => $layoutFixed,
        'width'       => $usableWidthTw,
        'unit'        => $widthUnit,
    ]);
	
	
    $table = $section->addTable($tableStyleName);

    // header row
    $table->addRow(Converter::cmToTwip(0.85), ['tblHeader' => true]);
    foreach ($headers as $i => $h) {
        $w = $colWidths[$i] ?? 2000;
        $cell = $table->addCell($w, ['valign' => 'center']);

        $h = xmlSafe($h);
        $lines = preg_split("/\n/u", $h);

        foreach ($lines as $line) {
            if ($line === '') $line = ' ';
            $cell->addText($line, ['bold' => true, 'size' => 9], $paraCenterTight);
			
        }
    }

    // body rows
    if (empty($rows)) {
        $table->addRow(Converter::cmToTwip(1.0));
        $totalCols = max(1, count($headers));
        $mergeCell = $table->addCell(array_sum($colWidths ?: [2000]), ['valign' => 'center', 'gridSpan' => $totalCols]);
        $mergeCell->addText(xmlSafe($noDataText), ['italic' => true, 'size' => 9, 'color' => '666666'], $paraCenterTight);
    } else {
        foreach ($rows as $r) {
            if (!is_array($r)) continue;

            $table->addRow(Converter::cmToTwip(1.0));
            foreach ($r as $i => $val) {
                $w = $colWidths[$i] ?? 2000;
                $isRight = in_array($i, $numericCols, true) || in_array($i, $moneyCols, true);

                $cell = $table->addCell($w, ['valign' => 'top']);
                $formatted = $formatCell($val, (int)$i);

                $cell->addText(
                    xmlSafe($formatted),
                    ['size' => 9],
                    $isRight ? $paraRightTight : $paraLeftTight
                );
            }
        }
    }

    // ===============================
    // FOOTER
    // ===============================
    $footer = $section->addFooter();
    $footer->addTextBreak(1);

    $footerFont = ['size' => 10, 'color' => '999999'];
    $footer->addText(xmlSafe('Printed by: ' . ($opt['printedBy'] ?? '-')), $footerFont, ['alignment' => Jc::LEFT]);
    $footer->addText(xmlSafe('Date printed: ' . ($opt['datePrinted'] ?? date('d/m/Y'))), $footerFont, ['alignment' => Jc::LEFT]);
    $footer->addPreserveText('Page {PAGE} of {NUMPAGES}', $footerFont, ['alignment' => Jc::RIGHT]);

    // ===============================
    // WRITE TEMP DOCX
    // ===============================
    $baseName = $opt['filename'] ?? ('Laporan_' . date('Ymd_His'));
    $baseName = preg_replace('/\.(pdf|docx)$/i', '', $baseName);

    $tmpFile = tempnam(sys_get_temp_dir(), 'stride_report_');
    if ($tmpFile === false) throw new RuntimeException('Failed to create temp file');

    $tmpDocx = $tmpFile . '.docx';
    @rename($tmpFile, $tmpDocx);

    $writer = IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save($tmpDocx);

    if (!file_exists($tmpDocx) || filesize($tmpDocx) === 0) {
        @unlink($tmpDocx);
        throw new RuntimeException('Failed to generate DOCX');
    }

    // ===============================
    // OUTPUT DOCX
    // ===============================
    if ($outputType === 'docx') {
        $downloadName = $baseName . '.docx';

        while (ob_get_level() > 0) { @ob_end_clean(); }

        if (headers_sent($hf, $hl)) {
            throw new RuntimeException("Headers already sent at {$hf}:{$hl}");
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($tmpDocx));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: public');
        header('Expires: 0');

        readfile($tmpDocx);
        @unlink($tmpDocx);
        exit;
    }

    // ===============================
    // CONVERT TO PDF + STREAM
    // ===============================
    $tmpPdf = convertDocxToPdf($tmpDocx);
    $downloadName = $baseName . '.pdf';

    while (ob_get_level() > 0) { @ob_end_clean(); }

    if (headers_sent($hf, $hl)) {
        throw new RuntimeException("Headers already sent at {$hf}:{$hl}");
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($tmpPdf));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: public');
    header('Expires: 0');

    readfile($tmpPdf);

    @unlink($tmpDocx);
    @unlink($tmpPdf);
    exit;
}

// ===============================
// REPORT BLOCKS (same as bro punya, call outputWordReportStrideStyle())
// ===============================

// =====================================================
// REPORT 1 ONLY
// =====================================================
if ($tajuk === 'report1') {

    $filterJenisSql = '';
    $titleJenis = 'SEMUA JENIS UJIAN';
    if ($jenis_ujian_id !== '' && $jenis_ujian_id !== '0') {
        $filterJenisSql = ' AND a.application_id = ?';
        $titleJenis = $jenis_ujian !== '' ? $jenis_ujian : 'JENIS UJIAN DIPILIH';
    }

    if ($bahagian_id == '0') {

        $title = "LAPORAN MENGIKUT KATEGORI UJIAN ($titleJenis) SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk,
                    CONCAT(b.name, ' / ', b.company_name) AS Pemohon,
                    COALESCE(c.totalTestsCount, 0) AS totalTestsCount,
                    COALESCE(c.totalSampleCount, 0) AS totalSampleCount
                FROM permohonan_ujian a
                LEFT JOIN rekod_ujian c ON c.stride_id = a.stride_id
                JOIN applicants b ON a.applicant_id = b.id
                JOIN lookup_jenis_ujian d ON a.application_id = d.id
                WHERE a.tarikh_terima_surat BETWEEN ? AND ?" . $filterJenisSql . "
                ORDER BY d.id ASC";

        $stmt = $conn->prepare($sql);
        if ($filterJenisSql !== '') {
            $stmt->bind_param("ssi", $start_sql, $end_sql, $jenis_ujian_id);
        } else {
            $stmt->bind_param("ss", $start_sql, $end_sql);
        }

    } else {

        $title = "LAPORAN MENGIKUT KATEGORI UJIAN ($titleJenis) BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk,
                    CONCAT(b.name, ' / ', b.company_name) AS Pemohon,
                    COALESCE(c.totalTestsCount, 0) AS totalTestsCount,
                    COALESCE(c.totalSampleCount, 0) AS totalSampleCount
                FROM permohonan_ujian a
                LEFT JOIN rekod_ujian c ON c.stride_id = a.stride_id
                JOIN applicants b ON a.applicant_id = b.id
                JOIN lookup_jenis_ujian d ON a.application_id = d.id
                WHERE a.tarikh_terima_surat BETWEEN ? AND ?
                  AND a.ownership = ?" . $filterJenisSql . "
                ORDER BY d.id ASC";

        $stmt = $conn->prepare($sql);
        if ($filterJenisSql !== '') {
            $stmt->bind_param("sssi", $start_sql, $end_sql, $bahagian_id, $jenis_ujian_id);
        } else {
            $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
        }
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    $bil = 1;
    while ($r = $result->fetch_assoc()) {
        $rows[] = [
            $bil,
            $r['stride_id'],
            $r['Kategori'],
            $r['tajuk'],
            $r['Pemohon'],
            $r['totalSampleCount'],
            $r['totalTestsCount'],
        ];
        $bil++;
    }

    $headers = [
        "BIL.",
        "STRIDE ID",
        "KATEGORI",
        "TAJUK",
        "NAMA PEMOHON /\nSYARIKAT",
        "JUMLAH\nSAMPEL",
        "JUMLAH\nPENGUJIAN"
    ];

    $colWidths = [900, 1500, 2200, 2200, 4200, 1500, 1500];

    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    $nama_file = "Laporan_Bahagian_Mengikut_Jenis_Aktiviti_Ujian_" . date('Ymd_His');
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg',
        'orgLines'       => $orgLines,
        'reportHeading1' => "BAHAGIAN MENGIKUT JENIS AKTIVITI UJIAN",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
        'numericCols'    => [0,5,6],
        'moneyCols'      => [],
        'noDataText'     => 'Tiada rekod ditemui bagi tempoh tarikh yang dipilih.',
        'output'         => 'pdf',
        'orientation'    => 'landscape',
    ]);
}

// =====================================================
// REPORT 2
// =====================================================
if ($tajuk == 'report2') {

    $filterAktivitiLainSql = '';
    $titleAktivitiLain = 'SEMUA AKTIVITI';
    if ($jenis_aktiviti_lain_id !== '' && $jenis_aktiviti_lain_id !== '0') {
        $filterAktivitiLainSql = ' AND a.application_id = ?';
        $titleAktivitiLain = $jenis_aktiviti_lain !== '' ? $jenis_aktiviti_lain : 'AKTIVITI DIPILIH';
    }

    if ($bahagian_id == '0') {

        $title = "LAPORAN MENGIKUT KATEGORI LAIN-LAIN ($titleAktivitiLain) SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk,
                    CONCAT(b.name, ' / ', b.company_name) AS Pemohon,
                    COALESCE(c.totalTestsCount, 0) AS totalTestsCount,
                    COALESCE(c.totalSampleCount, 0) AS totalSampleCount
                FROM permohonan_lain_lain a
                LEFT JOIN pll_permohonan aa
                    ON aa.stride_id = a.stride_id
                    AND aa.tarikh_terima_surat BETWEEN ? AND ?
                LEFT JOIN rekod_ujian c
                    ON c.stride_id = a.stride_id
                JOIN applicants b
                    ON a.applicant_id = b.id
                JOIN lookup_jenis_perkhidmatan_lain d
                    ON a.application_id = d.id
                WHERE 1=1" . $filterAktivitiLainSql . "
                ORDER BY d.id ASC";

        $stmt = $conn->prepare($sql);
        if ($filterAktivitiLainSql !== '') {
            $stmt->bind_param("ssi", $start_sql, $end_sql, $jenis_aktiviti_lain_id);
        } else {
            $stmt->bind_param("ss", $start_sql, $end_sql);
        }

    } else {

        $title = "LAPORAN MENGIKUT KATEGORI LAIN-LAIN ($titleAktivitiLain) BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk,
                    CONCAT(b.name, ' / ', b.company_name) AS Pemohon,
                    COALESCE(c.totalTestsCount, 0) AS totalTestsCount,
                    COALESCE(c.totalSampleCount, 0) AS totalSampleCount
                FROM permohonan_lain_lain a
                LEFT JOIN pll_permohonan aa
                    ON aa.stride_id = a.stride_id
                    AND aa.tarikh_terima_surat BETWEEN ? AND ?
                    AND aa.bahagian = ?
                LEFT JOIN rekod_ujian c
                    ON c.stride_id = a.stride_id
                JOIN applicants b
                    ON a.applicant_id = b.id
                JOIN lookup_jenis_perkhidmatan_lain d
                    ON a.application_id = d.id
                WHERE 1=1" . $filterAktivitiLainSql . "
                ORDER BY d.id ASC";

        $stmt = $conn->prepare($sql);
        if ($filterAktivitiLainSql !== '') {
            $stmt->bind_param("sssi", $start_sql, $end_sql, $bahagian_id, $jenis_aktiviti_lain_id);
        } else {
            $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
        }
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    $bil = 1;
    while ($r = $result->fetch_assoc()) {
        $rows[] = [$bil, $r['stride_id'], $r['Kategori'], $r['tajuk'], $r['Pemohon'], $r['totalSampleCount'], $r['totalTestsCount']];
        $bil++;
    }

    $headers = ["BIL.","STRIDE ID","KATEGORI","TAJUK","NAMA PEMOHON /\nSYARIKAT","JUMLAH\nSAMPEL","JUMLAH\nPENGUJIAN"];
    $colWidths = [900,1500,2200,2200,4200,1500,1500];

    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    $nama_file = "Laporan_Bahagian_Mengikut_Aktiviti_LainLain_" . date('Ymd_His');
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg',
        'orgLines'       => $orgLines,
        'reportHeading1' => "BAHAGIAN MENGIKUT JENIS AKTIVITI (LAIN-LAIN)",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
        'numericCols'    => [0,5,6],
        'moneyCols'      => [],
        'noDataText'     => 'Tiada rekod ditemui bagi tempoh tarikh yang dipilih.',
        'output'         => 'pdf',
        'orientation'    => 'landscape',
    ]);
}

// =====================================================
// REPORT 3
// =====================================================
if ($tajuk == 'report3') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN PERKHIDMATAN TEKNIKAL SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT e.nama, COUNT(a.stride_id) AS jumlah
                FROM permohonan_lain_lain a
                LEFT JOIN pll_permohonan aa
                    ON aa.stride_id = a.stride_id
                    AND aa.tarikh_terima_surat BETWEEN ? AND ?
                LEFT JOIN rekod_ujian c
                    ON c.stride_id = a.stride_id
                JOIN applicants b
                    ON a.applicant_id = b.id
                JOIN lookup_jenis_perkhidmatan_lain d
                    ON a.application_id = d.id
                JOIN lookup_bahagian_pengguna e
                    ON aa.bahagian = e.id
                WHERE a.application_id IN (1,2,3,4,12)
                GROUP BY e.nama
                ORDER BY e.id ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_sql, $end_sql);

    } else {

        $title = "LAPORAN PERKHIDMATAN TEKNIKAL BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT e.nama, COUNT(a.stride_id) AS jumlah
                FROM permohonan_lain_lain a
                LEFT JOIN pll_permohonan aa
                    ON aa.stride_id = a.stride_id
                    AND aa.tarikh_terima_surat BETWEEN ? AND ?
                LEFT JOIN rekod_ujian c
                    ON c.stride_id = a.stride_id
                JOIN applicants b
                    ON a.applicant_id = b.id
                JOIN lookup_jenis_perkhidmatan_lain d
                    ON a.application_id = d.id
                JOIN lookup_bahagian_pengguna e
                    ON aa.bahagian = e.id
                WHERE a.application_id IN (1,2,3,4,12)
                  AND aa.bahagian = ?
                GROUP BY e.nama
                ORDER BY e.id ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    $bil = 1;
    while ($r = $result->fetch_assoc()) {
        $rows[] = [$bil, $r['nama'], $r['jumlah']];
        $bil++;
    }

    $headers = ["BIL.","BAHAGIAN","BILANGAN PERMOHONAN"];
    $colWidths = [900,6500,2200];

    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    $nama_file = "Laporan_Perkhidmatan_Teknikal_" . date('Ymd_His');
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg',
        'orgLines'       => $orgLines,
        'reportHeading1' => "LAPORAN PERKHIDMATAN TEKNIKAL",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
        'numericCols'    => [0,2],
        'moneyCols'      => [],
        'noDataText'     => 'Tiada rekod ditemui bagi tempoh tarikh yang dipilih.',
        'output'         => 'pdf',
        'orientation'    => 'portrait',
    ]);
}

// =====================================================
// REPORT 4
// =====================================================
if ($tajuk == 'report4') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN PERKHIDMATAN TEKNIKAL BERBAYAR SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT
                    e.nama AS Bahagian,
                    d.nama AS Perkhidmatan,
                    FORMAT(SUM(c.quotation_amount), 2) AS JumlahSebutHarga,
                    FORMAT(SUM(cc.jumlah), 2) AS JumlahBayaran
                FROM permohonan_lain_lain a
                LEFT JOIN pll_permohonan aa
                    ON aa.stride_id = a.stride_id
                    AND aa.tarikh_terima_surat BETWEEN ? AND ?
                JOIN senarai_sebut_harga c
                    ON c.portal_id = a.stride_id
                LEFT JOIN rekod_bayaran cc
                    ON cc.portal_id = a.stride_id
                    AND cc.tarikh_sah IS NOT NULL
                JOIN applicants b
                    ON a.applicant_id = b.id
                JOIN lookup_jenis_perkhidmatan_lain d
                    ON a.application_id = d.id
                JOIN lookup_bahagian_pengguna e
                    ON aa.bahagian = e.id
                WHERE a.application_id IN (1,2,3,4,12)
                  AND a.status_bayaran = 'BAYAR'
                GROUP BY e.nama, d.nama
                ORDER BY e.id ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_sql, $end_sql);

    } else {

        $title = "LAPORAN PERKHIDMATAN TEKNIKAL BERBAYAR BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT
                    e.nama AS Bahagian,
                    d.nama AS Perkhidmatan,
                    FORMAT(SUM(c.quotation_amount), 2) AS JumlahSebutHarga,
                    FORMAT(SUM(cc.jumlah), 2) AS JumlahBayaran
                FROM permohonan_lain_lain a
                LEFT JOIN pll_permohonan aa
                    ON aa.stride_id = a.stride_id
                    AND aa.tarikh_terima_surat BETWEEN ? AND ?
                JOIN senarai_sebut_harga c
                    ON c.portal_id = a.stride_id
                LEFT JOIN rekod_bayaran cc
                    ON cc.portal_id = a.stride_id
                    AND cc.tarikh_sah IS NOT NULL
                JOIN applicants b
                    ON a.applicant_id = b.id
                JOIN lookup_jenis_perkhidmatan_lain d
                    ON a.application_id = d.id
                JOIN lookup_bahagian_pengguna e
                    ON aa.bahagian = e.id
                WHERE a.application_id IN (1,2,3,4,12)
                  AND a.status_bayaran = 'BAYAR'
                  AND aa.bahagian = ?
                GROUP BY e.nama, d.nama
                ORDER BY e.id ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    $bil = 1;
    while ($r = $result->fetch_assoc()) {
        $rows[] = [$bil, $r['Bahagian'], $r['Perkhidmatan'], $r['JumlahSebutHarga'], $r['JumlahBayaran']];
        $bil++;
    }

    $headers = ["BIL.","BAHAGIAN","AKTIVITI","JUMLAH SEBUT HARGA","JUMLAH BAYARAN"];
    $colWidths = [900,3400,5200,2200,2200];

    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    $nama_file = "Laporan_Perkhidmatan_Teknikal_Berbayar_" . date('Ymd_His');
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg',
        'orgLines'       => $orgLines,
        'reportHeading1' => "LAPORAN PERKHIDMATAN TEKNIKAL BERBAYAR",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
        'numericCols'    => [0],
        'moneyCols'      => [3,4],
        'currencyPrefix' => 'RM ',
        'noDataText'     => 'Tiada rekod perkhidmatan teknikal berbayar bagi tempoh tarikh yang dipilih.',
        'output'         => 'pdf',
        'orientation'    => 'landscape',
    ]);
}

// =====================================================
// REPORT 5
// =====================================================
if ($tajuk == 'report5') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN PERKHIDMATAN TEKNIKAL TIDAK BERBAYAR SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT 
                    e.nama AS Bahagian,
                    d.nama AS Perkhidmatan,
                    COUNT(DISTINCT a.stride_id) AS BilanganCaj,
                    COALESCE(SUM(aa.nilai_permohonan), 0) AS JumlahCajTidakBerbayar
                FROM permohonan_lain_lain a
                JOIN pll_permohonan aa 
                    ON aa.stride_id = a.stride_id
                JOIN lookup_jenis_perkhidmatan_lain d 
                    ON a.application_id = d.id
                JOIN lookup_bahagian_pengguna e 
                    ON aa.bahagian = e.id
                WHERE aa.tarikh_terima_surat BETWEEN ? AND ?
                  AND a.application_id IN (1,2,3,4,12)
                  AND a.status_bayaran = 'PERCUMA'
                GROUP BY e.nama, d.nama
                ORDER BY e.id ASC, d.id ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_sql, $end_sql);

    } else {

        $title = "LAPORAN PERKHIDMATAN TEKNIKAL TIDAK BERBAYAR BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT 
                    e.nama AS Bahagian,
                    d.nama AS Perkhidmatan,
                    COUNT(DISTINCT a.stride_id) AS BilanganCaj,
                    COALESCE(SUM(aa.nilai_permohonan), 0) AS JumlahCajTidakBerbayar
                FROM permohonan_lain_lain a
                JOIN pll_permohonan aa 
                    ON aa.stride_id = a.stride_id
                JOIN lookup_jenis_perkhidmatan_lain d 
                    ON a.application_id = d.id
                JOIN lookup_bahagian_pengguna e 
                    ON aa.bahagian = e.id
                WHERE aa.tarikh_terima_surat BETWEEN ? AND ?
                  AND a.application_id IN (1,2,3,4,12)
                  AND a.status_bayaran = 'PERCUMA'
                  AND aa.bahagian = ?
                GROUP BY e.nama, d.nama
                ORDER BY e.id ASC, d.id ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    $bil = 1;

    $fmtRM = function ($num): string {
        $n = is_numeric($num) ? (float)$num : 0;
        return 'RM ' . number_format($n, 2);
    };

    while ($r = $result->fetch_assoc()) {
        $rows[] = [
            $bil,
            $r['Bahagian'] ?? '',
            $r['Perkhidmatan'] ?? '',
            (string)($r['BilanganCaj'] ?? '0'),
            $fmtRM($r['JumlahCajTidakBerbayar'] ?? 0),
        ];
        $bil++;
    }

    $headers = ["BIL.","BAHAGIAN","PERKHIDMATAN","BILANGAN\nCAJ","JUMLAH CAJ\nTIDAK BERBAYAR (RM)"];
    $colWidths = [900,3400,5400,1600,2400];

    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    $nama_file = "Laporan_Perkhidmatan_Teknikal_Tidak_Berbayar_" . date('Ymd_His');
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg',
        'orgLines'       => $orgLines,
        'reportHeading1' => "LAPORAN PERKHIDMATAN TEKNIKAL TIDAK BERBAYAR",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
        'output'         => 'pdf',
        'orientation'    => 'landscape',
        'numericCols'    => [0,3],
        'moneyCols'      => [4],
        'currencyPrefix' => 'RM ',
    ]);
}

// =====================================================
// REPORT 6
// =====================================================
if ($tajuk == 'report6') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN PENGUJIAN TENDER SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT 
                    a.stride_id,
                    CONCAT(b.name,' / ', b.company_name) AS nama_syarikat,
                    COALESCE(c.jumlah, 0) AS jumlah_bayaran,
                    c.tarikh_sah AS tarikh_sah,
                    d.quotation_reference AS quote
                FROM permohonan_ujian a
                JOIN applicants b ON a.applicant_id = b.id
                JOIN senarai_sebut_harga d ON a.stride_id = d.portal_id
                LEFT JOIN rekod_bayaran c 
                    ON d.id_pembayaran = c.id
                    AND d.quotation_reference = c.quotation_reference
                WHERE a.tarikh_terima_surat BETWEEN ? AND ?
                  AND a.application_id = 3
                ORDER BY a.tarikh_terima_surat ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_sql, $end_sql);

    } else {

        $title = "LAPORAN PENGUJIAN TENDER BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT 
                    a.stride_id,
                    CONCAT(b.name,' / ', b.company_name) AS nama_syarikat,
                    COALESCE(c.jumlah, 0) AS jumlah_bayaran,
                    c.tarikh_sah AS tarikh_sah,
                    d.quotation_reference AS quote
                FROM permohonan_ujian a
                JOIN applicants b ON a.applicant_id = b.id
                JOIN senarai_sebut_harga d ON a.stride_id = d.portal_id
                LEFT JOIN rekod_bayaran c 
                    ON d.id_pembayaran = c.id
                    AND d.quotation_reference = c.quotation_reference
                WHERE a.tarikh_terima_surat BETWEEN ? AND ?
                  AND a.application_id = 3
                  AND a.ownership = ?
                ORDER BY a.tarikh_terima_surat ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    $bil = 1;

    $fmtRM = function ($num): string {
        $n = is_numeric($num) ? (float)$num : 0;
        return 'RM ' . number_format($n, 2);
    };

    $fmtDateDMY = function ($dt): string {
        if (empty($dt)) return '';
        try {
            $d = new DateTime($dt);
            return $d->format('d-m-Y');
        } catch (Exception $e) {
            return '';
        }
    };

    while ($r = $result->fetch_assoc()) {
        $rows[] = [
            $bil,
            $r['nama_syarikat'] ?? '',
            $r['stride_id'] ?? '',
            $r['quote'] ?? '',
            $fmtDateDMY($r['tarikh_sah'] ?? ''),
            $fmtRM($r['jumlah_bayaran'] ?? 0),
        ];
        $bil++;
    }

    $headers = ["BIL.","NAMA PEMOHON /\nSYARIKAT","STRIDE ID","SEBUT HARGA\nTENDER","TARIKH\nBAYAR","JUMLAH\nBAYARAN (RM)"];
    $colWidths = [800,5200,1500,2400,1600,2000];

    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    $nama_file = "Laporan_Pengujian_Tender_" . date('Ymd_His');
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg',
        'orgLines'       => $orgLines,
        'reportHeading1' => "LAPORAN PENGUJIAN TENDER",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
        'output'         => 'pdf',
        'orientation'    => 'landscape',
        'numericCols'    => [0],
        'moneyCols'      => [5],
        'currencyPrefix' => 'RM ',
    ]);
}

// =====================================================
// REPORT 7
// =====================================================
if ($tajuk == 'report7') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN PENGUJIAN BUKAN TENDER SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT 
                    a.stride_id,
                    CONCAT(b.name,' / ', b.company_name) AS nama_syarikat, e.nama AS bahagian,
                    COALESCE(c.jumlah, 0) AS jumlah_bayaran,
                    c.tarikh_sah AS tarikh_sah,
                    d.quotation_reference AS quote
                FROM permohonan_ujian a
                JOIN applicants b ON a.applicant_id = b.id
                JOIN senarai_sebut_harga d ON a.stride_id = d.portal_id
				JOIN lookup_bahagian_pengguna e ON a.ownership = e.id
                LEFT JOIN rekod_bayaran c 
                    ON d.id_pembayaran = c.id
                    AND d.quotation_reference = c.quotation_reference
                WHERE a.tarikh_terima_surat BETWEEN ? AND ?
                  AND a.application_id IN (1,2)
                ORDER BY a.tarikh_terima_surat ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_sql, $end_sql);

    } else {

        $title = "LAPORAN PENGUJIAN BUKAN TENDER BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT 
                    a.stride_id,
                    CONCAT(b.name,' / ', b.company_name) AS nama_syarikat, e.nama AS bahagian,
                    COALESCE(c.jumlah, 0) AS jumlah_bayaran,
                    c.tarikh_sah AS tarikh_sah,
                    d.quotation_reference AS quote
                FROM permohonan_ujian a
                JOIN applicants b ON a.applicant_id = b.id
                JOIN senarai_sebut_harga d ON a.stride_id = d.portal_id
				JOIN lookup_bahagian_pengguna e ON a.ownership = e.id
                LEFT JOIN rekod_bayaran c 
                    ON d.id_pembayaran = c.id
                    AND d.quotation_reference = c.quotation_reference
                WHERE a.tarikh_terima_surat BETWEEN ? AND ?
                  AND a.application_id IN (1,2)
                  AND a.ownership = ?
                ORDER BY a.tarikh_terima_surat ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    $bil = 1;

    $fmtRM = function ($num): string {
        $n = is_numeric($num) ? (float)$num : 0;
        return 'RM ' . number_format($n, 2);
    };

    $fmtDateDMY = function ($dt): string {
        if (empty($dt)) return '';
        try {
            $d = new DateTime($dt);
            return $d->format('d-m-Y');
        } catch (Exception $e) {
            return '';
        }
    };

    while ($r = $result->fetch_assoc()) {
        $rows[] = [
            $bil,
            $r['nama_syarikat'] ?? '',
			$r['bahagian'] ?? '',
            $r['stride_id'] ?? '',
            $r['quote'] ?? '',
            $fmtDateDMY($r['tarikh_sah'] ?? ''),
            $fmtRM($r['jumlah_bayaran'] ?? 0),
        ];
        $bil++;
    }

    $headers = ["BIL.","NAMA PEMOHON /\nSYARIKAT", "BAHAGIAN", "STRIDE ID","SEBUT HARGA","TARIKH\nBAYAR","JUMLAH\nBAYARAN (RM)"];
    $colWidths = [800,3700,4800,1500,2400,1600,2000];

    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    $nama_file = "Laporan_Pengujian_Bukan_Tender_" . date('Ymd_His');
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg',
        'orgLines'       => $orgLines,
        'reportHeading1' => "LAPORAN PENGUJIAN BUKAN TENDER",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
        'output'         => 'pdf',
        'orientation'    => 'landscape',
        'numericCols'    => [0],
        'moneyCols'      => [5],
        'currencyPrefix' => 'RM ',
    ]);
}

http_response_code(400);
exit('Invalid report selected');
