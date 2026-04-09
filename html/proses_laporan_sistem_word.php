<?php

session_start();
require 'include/protected.php';
require 'config/db.php';
require 'functions/functions.php';

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    die('CSRF validation failed');
}

unset($_SESSION['csrf_token']);

$conn = getDbConnection();
require 'vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;

// =====================================================
// INPUT
// =====================================================
$tajuk = filter_input(INPUT_POST, "report_title", FILTER_SANITIZE_SPECIAL_CHARS);
$startdate = filter_input(INPUT_POST, "date_from", FILTER_SANITIZE_SPECIAL_CHARS);
$enddate = filter_input(INPUT_POST, "date_to", FILTER_SANITIZE_SPECIAL_CHARS);
$bahagian_id = filter_input(INPUT_POST, "bahagian_id", FILTER_SANITIZE_SPECIAL_CHARS);

// Dapatkan nama bahagian
$bahagian = '';
if (!empty($bahagian_id)) {
    $sqlBahagian = "SELECT nama FROM lookup_bahagian_pengguna WHERE id = ?";
    $stmtBahagian = $conn->prepare($sqlBahagian);
    $stmtBahagian->bind_param("i", $bahagian_id);
    $stmtBahagian->execute();
    $resBahagian = $stmtBahagian->get_result();
    $rowBahagian = $resBahagian->fetch_assoc();
    $bahagian = strtoupper($rowBahagian['nama'] ?? '');
}

// Function to convert dd-mm-yyyy to yyyy-mm-dd for SQL
function to_sql_date($date) {
    $d = DateTime::createFromFormat('d-m-Y', $date);
    return $d ? $d->format('Y-m-d') : null;
}

$start_sql = to_sql_date($startdate);
$end_sql   = to_sql_date($enddate);



function xmlSafe($text): string
{
    if ($text === null) return '';
    $text = (string)$text;

    // Normalize line breaks
    $text = str_replace(["\r\n", "\r"], "\n", $text);

    // Ensure UTF-8
    if (function_exists('mb_check_encoding') && !mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8', 'auto');
    }

    // Remove invalid XML 1.0 chars
    $text = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $text);

    // ✅ Escape XML reserved chars (INI YANG FIX DOCX CORRUPT)
    // ENT_XML1 akan convert & to &amp;, < to &lt;, etc.
    $text = htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');

    return $text;
}





// =====================================================
// WORD GENERATOR (STRIDE HEADER/FOOTER STYLE)
// =====================================================
function outputWordReportStrideStyle(array $opt)
{
    // ==========================================================
    // PREVENT DOCX CORRUPTION DUE TO BUFFER / COMPRESSION
    // ==========================================================
    @ini_set('zlib.output_compression', '0');
    @ini_set('output_buffering', '0');
    @ini_set('implicit_flush', '1');

    if (function_exists('apache_setenv')) {
        @apache_setenv('no-gzip', '1');
    }

    while (ob_get_level() > 0) {
        @ob_end_clean();
    }

    // ==========================================================
    // Safety: ensure arrays exist
    // ==========================================================
    $headers   = (!empty($opt['headers']) && is_array($opt['headers'])) ? $opt['headers'] : [];
    $rows      = (!empty($opt['rows']) && is_array($opt['rows'])) ? $opt['rows'] : [];
    $colWidths = (!empty($opt['colWidths']) && is_array($opt['colWidths'])) ? $opt['colWidths'] : [];

    // optional behaviour
    $numericCols = (!empty($opt['numericCols']) && is_array($opt['numericCols'])) ? $opt['numericCols'] : [];
    $moneyCols   = (!empty($opt['moneyCols']) && is_array($opt['moneyCols'])) ? $opt['moneyCols'] : [];
    $noDataText  = $opt['noDataText'] ?? 'No data found for selected date range.';
    $currencyPrefix = $opt['currencyPrefix'] ?? 'RM ';

    if (empty($colWidths) && !empty($headers)) {
        $colWidths = array_fill(0, count($headers), 2000);
    }

    // ==========================================================
    // Helper: format cell value (NULL/angka/RM)
    // ==========================================================
    $formatCell = function ($val, int $colIndex) use ($moneyCols, $numericCols, $currencyPrefix) : string {
        if ($val === null) return '';
        if (is_bool($val)) return $val ? '1' : '0';

        // convert to string early
        $s = trim((string)$val);

        if ($s === '' || strtolower($s) === 'null') return '';

        // money column formatting
        if (in_array($colIndex, $moneyCols, true)) {
            // remove thousands separators if already string "1,234.00" etc
            $n = str_replace([',', ' '], '', $s);

            if (is_numeric($n)) {
                return $currencyPrefix . number_format((float)$n, 2, '.', ',');
            }

            // if SQL already returned formatted (e.g. "1,234.00"), just prefix if not already
            if (stripos($s, 'RM') === 0) return $s;
            return $currencyPrefix . $s;
        }

        // numeric column formatting
        if (in_array($colIndex, $numericCols, true)) {
            $n = str_replace([',', ' '], '', $s);
            if (is_numeric($n)) {
                // if integer-like => no decimals
                if ((string)(int)$n === (string)$n || preg_match('/^\d+$/', $n)) {
                    return number_format((int)$n, 0, '.', ',');
                }
                return number_format((float)$n, 2, '.', ',');
            }
        }

        return $s;
    };

    // ==========================================================
    // PhpWord setup
    // ==========================================================
    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    $phpWord->setDefaultFontName('Calibri');
    $phpWord->setDefaultFontSize(10);

    $section = $phpWord->addSection([
        'marginTop'    => \PhpOffice\PhpWord\Shared\Converter::cmToTwip(1.5),
        'marginBottom' => \PhpOffice\PhpWord\Shared\Converter::cmToTwip(1.8),
        'marginLeft'   => \PhpOffice\PhpWord\Shared\Converter::cmToTwip(1.5),
        'marginRight'  => \PhpOffice\PhpWord\Shared\Converter::cmToTwip(1.5),
    ]);

    // ==========================================================
    // HEADER: BOX + LOGO LEFT + ORG TEXT CENTER (GRAY)
    // ==========================================================
    $header = $section->addHeader();

    $headerTable = $header->addTable([
        'borderSize'  => 8,
        'borderColor' => '666666',
        'cellMargin'  => 80,
        'alignment'   => \PhpOffice\PhpWord\SimpleType\JcTable::CENTER,
    ]);

    $headerTable->addRow(\PhpOffice\PhpWord\Shared\Converter::cmToTwip(2.2));

    $logoCell = $headerTable->addCell(\PhpOffice\PhpWord\Shared\Converter::cmToTwip(3.0), ['valign' => 'center']);
    if (!empty($opt['logoPath']) && file_exists($opt['logoPath'])) {
        $logoCell->addImage($opt['logoPath'], [
            'height' => 55,
            'wrappingStyle' => 'inline',
            'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
        ]);
    }

    $orgCell = $headerTable->addCell(\PhpOffice\PhpWord\Shared\Converter::cmToTwip(13.0), ['valign' => 'center']);
    $orgPara = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER];
    $orgFont = ['bold' => true, 'size' => 10, 'color' => '999999'];

    if (!empty($opt['orgLines']) && is_array($opt['orgLines'])) {
        foreach ($opt['orgLines'] as $line) {
            $orgCell->addText(xmlSafe($line), $orgFont, $orgPara);
        }
    }
	
	$header->addText(' ', ['size' => 1], ['spaceAfter' => 60]);

    // ==========================================================
    // BODY HEADINGS
    // ==========================================================
    $section->addTextBreak(1);

    $section->addText(
        xmlSafe($opt['reportHeading1'] ?? ''),
        ['bold' => true, 'size' => 11],
        ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::LEFT, 'spaceAfter' => 120]
    );

    $section->addText(
        xmlSafe($opt['reportHeading2'] ?? ''),
        ['bold' => true, 'size' => 11],
        ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::LEFT, 'spaceAfter' => 240]
    );

    // ==========================================================
    // TABLE STYLE
    // ==========================================================
    $tableStyleName = 'ReportTable';
    $phpWord->addTableStyle($tableStyleName, [
        'borderSize'  => 10,
        'borderColor' => '000000',
        'cellMargin'  => 80,
        'alignment'   => \PhpOffice\PhpWord\SimpleType\JcTable::START,
    ]);

    $table = $section->addTable($tableStyleName);

    // ==========================================================
    // HEADER ROW (repeat each page)
    // ==========================================================
    $table->addRow(\PhpOffice\PhpWord\Shared\Converter::cmToTwip(0.8), ['tblHeader' => true]);

    foreach ($headers as $i => $h) {
        $w = $colWidths[$i] ?? 2000;
        $cell = $table->addCell($w, ['valign' => 'center']);

        $h = xmlSafe($h);
        $lines = preg_split("/\n/u", $h);

        foreach ($lines as $line) {
            if ($line === '') $line = ' ';
            $cell->addText(
                $line,
                ['bold' => true, 'size' => 10],
                ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]
            );
        }
    }

    // ==========================================================
    // DATA ROWS (with auto formatting + numeric alignment)
    // ==========================================================
    if (empty($rows)) {
        // show 1 row "No data found" and merge across all columns
        $table->addRow(\PhpOffice\PhpWord\Shared\Converter::cmToTwip(1.0));
        $totalCols = max(1, count($headers));

        $mergeCell = $table->addCell(
            array_sum($colWidths ?: [2000]),
            ['valign' => 'center', 'gridSpan' => $totalCols]
        );

        $mergeCell->addText(
            xmlSafe($noDataText),
            ['italic' => true, 'size' => 10, 'color' => '666666'],
            ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]
        );
    } else {
        foreach ($rows as $r) {
            if (!is_array($r)) continue;

            $table->addRow(\PhpOffice\PhpWord\Shared\Converter::cmToTwip(1.0));

            foreach ($r as $i => $val) {
                $w = $colWidths[$i] ?? 2000;

                $isRight = in_array($i, $numericCols, true) || in_array($i, $moneyCols, true);
                $align = $isRight ? \PhpOffice\PhpWord\SimpleType\Jc::RIGHT : \PhpOffice\PhpWord\SimpleType\Jc::LEFT;

                $cell = $table->addCell($w, ['valign' => 'top']);
                $formatted = $formatCell($val, (int)$i);

                $cell->addText(
                    xmlSafe($formatted),
                    ['size' => 10],
                    ['alignment' => $align]
                );
            }
        }
    }

    // ==========================================================
    // FOOTER (Printed by + Date + Page X of Y)
    // ==========================================================
    $footer = $section->addFooter();
    $footer->addTextBreak(1);

    $footerFont = ['size' => 11, 'color' => '999999'];

    $footer->addText(
        xmlSafe('Printed by: ' . ($opt['printedBy'] ?? '-')),
        $footerFont,
        ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::LEFT]
    );

    $footer->addText(
        xmlSafe('Date printed: ' . ($opt['datePrinted'] ?? date('d/m/Y'))),
        $footerFont,
        ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::LEFT]
    );

    // ✅ Page numbering (right)
    $footer->addPreserveText(
        'Page {PAGE} of {NUMPAGES}',
        $footerFont,
        ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::RIGHT]
    );

    // ==========================================================
    // OUTPUT: write to temp file then stream (MOST STABLE)
    // ==========================================================
    $filename = $opt['filename'] ?? ('Laporan_' . date('Ymd_His') . '.docx');

    $tmpFile = tempnam(sys_get_temp_dir(), 'stride_report_');
    if ($tmpFile === false) {
        http_response_code(500);
        exit('Failed to create temp file');
    }
    $tmpDocx = $tmpFile . '.docx';
    @rename($tmpFile, $tmpDocx);

    $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save($tmpDocx);

    if (!file_exists($tmpDocx) || filesize($tmpDocx) === 0) {
        @unlink($tmpDocx);
        http_response_code(500);
        exit('Failed to generate DOCX');
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmpDocx));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: public');
    header('Expires: 0');

    readfile($tmpDocx);
    @unlink($tmpDocx);
    exit;
}



// =====================================================
// REPORT 1 ONLY
// =====================================================
if ($tajuk === 'report1') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN MENGIKUT KATEGORI UJIAN SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk,
                    CONCAT(b.name, ' / ', b.company_name) AS Pemohon,
                    COALESCE(c.totalTestsCount, 0) AS totalTestsCount,
                    COALESCE(c.totalSampleCount, 0) AS totalSampleCount
                FROM permohonan_ujian a
                LEFT JOIN rekod_ujian c ON c.stride_id = a.stride_id
                JOIN applicants b ON a.applicant_id = b.id
                JOIN lookup_jenis_ujian d ON a.application_id = d.id
                WHERE a.tarikh_terima_surat BETWEEN ? AND ?
                ORDER BY d.id ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_sql, $end_sql);

    } else {

        $title = "LAPORAN MENGIKUT KATEGORI UJIAN BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

        $sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk,
                    CONCAT(b.name, ' / ', b.company_name) AS Pemohon,
                    COALESCE(c.totalTestsCount, 0) AS totalTestsCount,
                    COALESCE(c.totalSampleCount, 0) AS totalSampleCount
                FROM permohonan_ujian a
                LEFT JOIN rekod_ujian c ON c.stride_id = a.stride_id
                JOIN applicants b ON a.applicant_id = b.id
                JOIN lookup_jenis_ujian d ON a.application_id = d.id
                WHERE a.tarikh_terima_surat BETWEEN ? AND ?
                  AND a.ownership = ?
                ORDER BY d.id ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
    }

    // EXECUTE
    $stmt->execute();
    $result = $stmt->get_result();

    // Build rows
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

    // Headers (with line breaks like sample)
    $headers = [
        "BIL.",
        "STRIDE ID",
        "KATEGORI",
        "TAJUK",
        "NAMA PEMOHON /\nSYARIKAT",
        "JUMLAH\nSAMPEL",
        "JUMLAH\nPENGUJIAN"
    ];

    // Column widths (twips) - adjust bila perlu
    $colWidths = [
        900,   // bil
        1500,  // stride id
        2200,  // kategori
        2200,  // tajuk
        3200,  // pemohon
        1500,  // sampel
        1500,  // pengujian
    ];

    // Header organisation lines (as per sample)
    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    // File name
    $nama_file = "Laporan_Bahagian_Mengikut_Jenis_Aktiviti_Ujian_" . date('Ymd_His') . ".docx";

    // Printed by (ambil dari session)
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    // Output Word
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
		 'numericCols' => [0,5,6],   
		'moneyCols'   => [], 
		'noDataText'  => 'Tiada rekod ditemui bagi tempoh tarikh yang dipilih.',
    ]);
	



}

//MULA : Laporan Bahagian Mengikut Jenis Aktiviti Lain-Lain
if ($tajuk == 'report2') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN MENGIKUT KATEGORI LAIN-LAIN SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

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
                ORDER BY d.id ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_sql, $end_sql);

    } else {

        $title = "LAPORAN MENGIKUT KATEGORI LAIN-LAIN BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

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
                ORDER BY d.id ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
    }

    // ============================================
    // EXECUTE SQL
    // ============================================
    $stmt->execute();
    $result = $stmt->get_result();

    // ============================================
    // BUILD ROWS UNTUK WORD
    // ============================================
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

    // Header table (line breaks macam template)
    $headers = [
        "BIL.",
        "STRIDE ID",
        "KATEGORI",
        "TAJUK",
        "NAMA PEMOHON /\nSYARIKAT",
        "JUMLAH\nSAMPEL",
        "JUMLAH\nPENGUJIAN"
    ];

    // Lebar kolum (twips) — sama macam report1
    $colWidths = [
        900,   // bil
        1500,  // stride id
        2200,  // kategori
        2200,  // tajuk
        3200,  // pemohon
        1500,  // sampel
        1500,  // pengujian
    ];

    // Org lines (versi terbaru yang brother update)
    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    // Nama fail
    $nama_file = "Laporan_Bahagian_Mengikut_Aktiviti_LainLain_" . date('Ymd_His') . ".docx";

    // Printed by
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    // Output Word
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
		'numericCols' => [0,5,6],   
		'moneyCols'   => [], 
		'noDataText'  => 'Tiada rekod ditemui bagi tempoh tarikh yang dipilih.',
    ]);
}
// TAMAT : Laporan Bahagian Mengikut Jenis Aktiviti Lain-Lain


//MULA : Laporan Perkhidmatan Teknikal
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

    // ============================================
    // EXECUTE SQL
    // ============================================
    $stmt->execute();
    $result = $stmt->get_result();

    // ============================================
    // BUILD ROWS UNTUK WORD
    // ============================================
    $rows = [];
    $bil = 1;

    while ($r = $result->fetch_assoc()) {
        $rows[] = [
            $bil,
            $r['nama'],
            $r['jumlah'],
        ];
        $bil++;
    }

    // Header table (3 kolum)
    $headers = [
        "BIL.",
        "BAHAGIAN",
        "BILANGAN PERMOHONAN"
    ];

    // Lebar kolum (twips) — sesuai untuk 3 kolum
    $colWidths = [
        900,   // BIL
        6500,  // BAHAGIAN
        2200,  // BILANGAN PERMOHONAN
    ];

    // Org lines (versi baru)
    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    // Nama fail Word
    $nama_file = "Laporan_Perkhidmatan_Teknikal_" . date('Ymd_His') . ".docx";

    // Printed by
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    // Output Word
    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg', // ✅ ikut path brother
        'orgLines'       => $orgLines,
        'reportHeading1' => "LAPORAN PERKHIDMATAN TEKNIKAL",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
		'numericCols' => [0,2],   
		'moneyCols'   => [], 
		'noDataText'  => 'Tiada rekod ditemui bagi tempoh tarikh yang dipilih.',
    ]);
}
// TAMAT : Laporan Perkhidmatan Teknikal



//MULA : Laporan Perkhidmatan Teknikal Berbayar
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

    // ============================================
    // EXECUTE SQL
    // ============================================
    $stmt->execute();
    $result = $stmt->get_result();

    // ============================================
    // BUILD ROWS UNTUK WORD
    // ============================================
    $rows = [];
    $bil = 1;

    while ($r = $result->fetch_assoc()) {
        $rows[] = [
            $bil,
            $r['Bahagian'],
            $r['Perkhidmatan'],
            $r['JumlahSebutHarga'],
            $r['JumlahBayaran'],
        ];
        $bil++;
    }

    // Header table (guna line break supaya kemas)
    $headers = [
        "BIL.",
        "BAHAGIAN",
        "PERKHIDMATAN",
        "JUMLAH SEBUT HARGA",
        "JUMLAH BAYARAN"
    ];

    // Lebar kolum (twips) — sesuai untuk 5 kolum
    $colWidths = [
        900,   // bil
        3400,  // bahagian
        4200,  // perkhidmatan
        2200,  // jumlah sebut harga
        2200,  // jumlah bayaran
    ];

    // Org lines (versi terbaru)
    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    // Nama fail Word
    $nama_file = "Laporan_Perkhidmatan_Teknikal_Berbayar_" . date('Ymd_His') . ".docx";

    // Printed by
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    // Output Word
    outputWordReportStrideStyle([
        'filename'       => $nama_file,
        'logoPath'       => __DIR__ . '/assets_auth/stride.jpg', // ✅ ikut path brother
        'orgLines'       => $orgLines,
        'reportHeading1' => "LAPORAN PERKHIDMATAN TEKNIKAL BERBAYAR",
        'reportHeading2' => $title,
        'headers'        => $headers,
        'rows'           => $rows,
        'colWidths'      => $colWidths,
        'printedBy'      => $printedBy,
        'datePrinted'    => date('d/m/Y'),
		'numericCols' => [0],        
	    'moneyCols'   => [3,4],
	    'currencyPrefix' => 'RM ',
	    'noDataText'  => 'Tiada rekod perkhidmatan teknikal berbayar bagi tempoh tarikh yang dipilih.',
    ]);
}
// TAMAT : Laporan Perkhidmatan Teknikal Berbayar



//MULA : Laporan Perkhidmatan Teknikal Tidak Berbayar (WORD)
if ($tajuk == 'report5') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN PERKHIDMATAN TEKNIKAL TIDAK BERBAYAR SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

        // ✅ Better: jangan guna FORMAT() di SQL, biar PHP format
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

    // ============================================
    // EXECUTE SQL
    // ============================================
    $stmt->execute();
    $result = $stmt->get_result();

    // ============================================
    // BUILD ROWS UNTUK WORD
    // ============================================
    $rows = [];
    $bil = 1;

    // helper RM format (consistent)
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

    // Kalau tiada rekod: letak 1 row "No data found"
    if (count($rows) === 0) {
        $rows[] = [
            '',
            'No data found for selected date range.',
            '',
            '',
            '',
        ];
    }

    // ============================================
    // HEADERS + WIDTHS
    // ============================================
    $headers = [
        "BIL.",
        "BAHAGIAN",
        "PERKHIDMATAN",
        "BILANGAN\nCAJ",
        "JUMLAH CAJ\nTIDAK BERBAYAR (RM)"
    ];

    // Lebar kolum (twips) — 5 kolum
    $colWidths = [
        900,   // BIL
        3200,  // Bahagian
        4200,  // Perkhidmatan
        1600,  // Bilangan Caj
        2400,  // Jumlah Caj (RM)
    ];

    // Org lines
    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    // Nama fail Word
    $nama_file = "Laporan_Perkhidmatan_Teknikal_Tidak_Berbayar_" . date('Ymd_His') . ".docx";

    // Printed by
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    // ============================================
    // OUTPUT WORD (gunakan function yang dah bulletproof)
    // ============================================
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
        // optional: kalau function brother dah support alignment numeric:
        // 'rightAlignCols' => [3,4], // D & E (0-based index)
    ]);
}
// TAMAT : Laporan Perkhidmatan Teknikal Tidak Berbayar (WORD)


//MULA : Laporan Pengujian Tender (WORD)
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

        $title = "LAPORAN PENGUJIAN TENDER BAGI $bahagianN BAGI TARIKH $startdate HINGGA $enddate";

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

    // ============================================
    // EXECUTE SQL
    // ============================================
    $stmt->execute();
    $result = $stmt->get_result();

    // ============================================
    // BUILD ROWS UNTUK WORD
    // ============================================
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

    // Kalau tiada rekod
    if (count($rows) === 0) {
        $rows[] = ['', 'No data found for selected date range.', '', '', '', ''];
    }

    // ============================================
    // HEADERS + WIDTHS
    // ============================================
    $headers = [
        "BIL.",
        "NAMA PEMOHON /\nSYARIKAT",
        "STRIDE ID",
        "SEBUT HARGA\nTENDER",
        "TARIKH\nBAYAR",
        "JUMLAH\nBAYARAN (RM)"
    ];

    // Lebar kolum (twips) — 6 kolum
    $colWidths = [
        800,   // bil
        4200,  // nama/syarikat
        1500,  // stride id
        2200,  // sebut harga tender
        1600,  // tarikh bayar
        2000,  // jumlah bayaran
    ];

    // Org lines
    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    // Nama fail Word
    $nama_file = "Laporan_Pengujian_Tender_" . date('Ymd_His') . ".docx";

    // Printed by
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    // ============================================
    // OUTPUT WORD
    // ============================================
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

        // Kalau function brother support right align column:
        // 'rightAlignCols' => [5], // JUMLAH BAYARAN (index 5)
    ]);
}
// TAMAT : Laporan Pengujian Tender (WORD)



//MULA : Laporan Pengujian Bukan Tender (WORD)
if ($tajuk == 'report7') {

    if ($bahagian_id == '0') {

        $title = "LAPORAN PENGUJIAN BUKAN TENDER SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";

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
                  AND a.application_id IN (1,2)
                ORDER BY a.tarikh_terima_surat ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_sql, $end_sql);

    } else {

        $title = "LAPORAN PENGUJIAN BUKAN TENDER BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";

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
                  AND a.application_id IN (1,2)
                  AND a.ownership = ?
                ORDER BY a.tarikh_terima_surat ASC;";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id);
    }

    // ============================================
    // EXECUTE SQL
    // ============================================
    $stmt->execute();
    $result = $stmt->get_result();

    // ============================================
    // BUILD ROWS UNTUK WORD
    // ============================================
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

    // Kalau tiada rekod
    if (count($rows) === 0) {
        $rows[] = ['', 'No data found for selected date range.', '', '', '', ''];
    }

    // ============================================
    // HEADERS + WIDTHS
    // ============================================
    $headers = [
        "BIL.",
        "NAMA PEMOHON /\nSYARIKAT",
        "STRIDE ID",
        "SEBUT HARGA",
        "TARIKH\nBAYAR",
        "JUMLAH\nBAYARAN (RM)"
    ];

    // Lebar kolum (twips) — 6 kolum
    $colWidths = [
        800,   // bil
        4200,  // nama/syarikat
        1500,  // stride id
        2200,  // sebut harga
        1600,  // tarikh bayar
        2000,  // jumlah bayaran
    ];

    // Org lines
    $orgLines = [
        "INSTITUT PENYELIDIKAN SAINS DAN TEKNOLOGI PERTAHANAN (STRIDE)",
        "KEMENTERIAN PERTAHANAN KOMPLEKS INDUK STRIDE,",
        "TAMAN BUKIT MEWAH FASA 9",
        "43000 KAJANG, SELANGOR",
    ];

    // Nama fail Word (✅ betulkan nama file report7)
    $nama_file = "Laporan_Pengujian_Bukan_Tender_" . date('Ymd_His') . ".docx";

    // Printed by
    $printedBy = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System User';

    // ============================================
    // OUTPUT WORD
    // ============================================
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

        // Kalau function brother support right align column:
        // 'rightAlignCols' => [5], // JUMLAH BAYARAN (index 5)
    ]);
}
// TAMAT : Laporan Pengujian Bukan Tender (WORD)



// Kalau tajuk bukan report1
http_response_code(400);
exit('Invalid report selected');
