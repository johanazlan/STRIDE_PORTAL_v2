<?php

session_start();
require 'include/protected.php';
require 'config/db.php';
require 'functions/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}


if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
	die('CSRF validation failed');
    exit;
}

unset($_SESSION['csrf_token']);

$conn = getDbConnection();
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$tajuk = filter_input(INPUT_POST, "report_title", FILTER_SANITIZE_SPECIAL_CHARS);
$startdate = filter_input(INPUT_POST, "date_from", FILTER_SANITIZE_SPECIAL_CHARS);
$enddate = filter_input(INPUT_POST, "date_to", FILTER_SANITIZE_SPECIAL_CHARS);


// Function to convert dd-mm-yyyy to yyyy-mm-dd for SQL
function to_sql_date($date) {
    $d = DateTime::createFromFormat('d-m-Y', $date);
    return $d ? $d->format('Y-m-d') : null;
}

function countBusinessDays($startDate, $endDate) {
    if (!$startDate || !$endDate) return ''; // kalau salah satu tarikh kosong, return kosong

    $start = new DateTime($startDate);
    $end   = new DateTime($endDate);

    // Pastikan kira dari hari selepas start hingga end
    if ($start > $end) return 0;

    $businessDays = 0;
    while ($start <= $end) {
        $dow = (int)$start->format('N'); // 1=Mon ... 7=Sun
        if ($dow < 6) { // exclude Saturday (6) & Sunday (7)
            $businessDays++;
        }
        $start->modify('+1 day');
    }
    return $businessDays;
}

if ($tajuk == 'laporan1') {
    // Query your data
    $sql = "SELECT pu.tajuk, pu.stride_id,  pu.bilangan_contoh, CONCAT(app.name, ', ', app.address) AS pemohon,
                   pu.tarikh_terima_surat, ujian.tarikh_keputusan, ujian.totalTestsCount, ujian.totalSampleCount,
				   ujian.analysts , ujian.startdate, lbp.nama AS bahagian, lup.nama AS unit
            FROM permohonan_ujian pu
            JOIN applicants app ON pu.applicant_id = app.id
            JOIN rekod_ujian ujian ON pu.stride_id = ujian.stride_id
			JOIN lookup_bahagian_pengguna lbp ON pu.ownership = lbp.id
			JOIN lookup_unit_pengguna lup ON pu.unit_ownership = lup.id
            WHERE pu.tarikh_terima_surat >= ? AND pu.tarikh_terima_surat <= ?
						AND ujian.tarikh_keputusan IS NOT NULL
			AND pu.application_id IN ('1', '2')
            ORDER BY pu.tarikh_terima_surat ASC";
    $stmt = $conn->prepare($sql);
    $start_sql = to_sql_date($startdate);
    $end_sql = to_sql_date($enddate);
    $stmt->bind_param("ss", $start_sql, $end_sql);
    $stmt->execute();
    $result = $stmt->get_result();

    // Start Excel
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Header row
    $headers = [
        "BIL.",
		"STRIDE ID",
        "PERKARA",
        "KUANTITI SAMPEL",
        "BILANGAN PENGUJIAN",
        // "JUMLAH PENGUJIAN SEBENAR",
        "NAMA DAN ALAMAT PENGIRIM",
		"BAHAGIAN",
		"UNIT",
        // "TARIKH SURAT DIKELUARKAN OLEH PENGIRIM",
        "TARIKH SURAT TERIMA DI BAHAGIAN",
        "PEGAWAI INCAJ & AHLI YANG TERLIBAT",
        "TARIKH MULA PENGUJIAN",
        "TARIKH SIAP  PENGUJIAN DAN LAPORAN",
        "BILANGAN HARI PENGUJIAN DAN LAPORAN DISIAPKAN",
        "ULASAN"
    ];
    $sheet->fromArray($headers, NULL, 'A1');
	
	

    $rowNum = 2;
    $bil = 1;

    while ($row = $result->fetch_assoc()) {
        // Format dates
        $tarikh_terima_surat = $row['tarikh_terima_surat'] ? date('d-m-Y', strtotime($row['tarikh_terima_surat'])) : '';
        $tarikh_keputusan = $row['tarikh_keputusan'] ? date('d-m-Y', strtotime($row['tarikh_keputusan'])) : '';
$tarikh_pengujian = $row['startdate'] ? date('d-m-Y', strtotime($row['startdate'])) : '';
        // Calculate day difference
        // $days_diff = '';
        // if ($row['tarikh_terima_surat'] && $row['tarikh_keputusan']) {
            // $dt1 = new DateTime($row['tarikh_terima_surat']);
            // $dt2 = new DateTime($row['tarikh_keputusan']);
            // $days_diff = $dt1->diff($dt2)->days;
        // }
		
		    $days_diff = countBusinessDays($row['tarikh_terima_surat'], $row['tarikh_keputusan']);

        $sheet->fromArray([
            $bil,
			$row['stride_id'],
            $row['tajuk'],
            $row['totalSampleCount'],
            $row['totalTestsCount'],  // BILANGAN PENGUJIAN
            // '', // JUMLAH PENGUJIAN SEBENAR
            $row['pemohon'],
			$row['bahagian'],
			$row['unit'],
            // '', // TARIKH SURAT DIKELUARKAN OLEH PENGIRIM
            $tarikh_terima_surat,
            $row['analysts'], // PEGAWAI INCAJ & AHLI YANG TERLIBAT
            $tarikh_pengujian, //$row['startdate'], // TARIKH MULA PENGUJIAN
            $tarikh_keputusan,
            $days_diff,
            ''  // ULASAN 
        ], NULL, 'A'.$rowNum);

        $rowNum++;
        $bil++;
    }

$sheet->getStyle('A1:N1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
      ->getStartColor()->setRGB('FFFF00');
	  
	  // Apply border to all cells that have data (A1 to M{lastRow})
$lastRow = $rowNum - 1;

// Wrap text only for column B (PERKARA)
$sheet->getStyle('B2:B' . $lastRow)->getAlignment()->setWrapText(true);
//$sheet->getStyle('N2:N' . $lastRow)->getAlignment()->setWrapText(true);

//Wrap Title Tertentu
$sheet->getStyle('G1')->getAlignment()->setWrapText(true);
$sheet->getStyle('H1')->getAlignment()->setWrapText(true);
$sheet->getStyle('I1')->getAlignment()->setWrapText(true);
$sheet->getStyle('J1')->getAlignment()->setWrapText(true);
$sheet->getStyle('K1')->getAlignment()->setWrapText(true);
$sheet->getStyle('L1')->getAlignment()->setWrapText(true);
$sheet->getStyle('M1')->getAlignment()->setWrapText(true);

// Set column B to a fixed, wide width
$sheet->getColumnDimension('C')->setWidth(50); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('G')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('H')->setWidth(15); // You can try 40, 50, 60 as needed

$sheet->getColumnDimension('I')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('J')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('K')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('L')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('M')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('N')->setWidth(40); // You can try 40, 50, 60 as needed
//$sheet->getColumnDimension('N')->setWidth(30); // You can try 40, 50, 60 as needed

// Limit row height to ~3 lines for all data rows
for ($i = 2; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}

// Auto-size columns C to M
foreach (range('C', 'H') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}


// ... your data insert loop here

// Add TOTAL row at the end
$totalRow = $rowNum; // $rowNum after last insert

$sheet->setCellValue('C' . $totalRow, 'TOTAL');
$sheet->setCellValue('D' . $totalRow, '=SUM(D2:D' . ($totalRow - 1) . ')');
$sheet->setCellValue('E' . $totalRow, '=SUM(E2:E' . ($totalRow - 1) . ')');
// $sheet->setCellValue('E' . $totalRow, '=SUM(E2:E' . ($totalRow - 1) . ')');

// Style total row
$sheet->getStyle('A' . $totalRow . ':E' . $totalRow)->applyFromArray([
    'fill' => [
        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
        'color' => ['rgb' => 'F4B084'], // Orange (Excel-style)
    ],
    'font' => [
        'bold' => true,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
        ],
    ],
]);
$sheet->getStyle('B' . $totalRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);



    // File name
    $nama_file = "Piagam_Ujian_Bukan_Tender_" . date('Ymd_His') . ".xlsx";


}

if ($tajuk == 'laporan2') {



// Query your data
    $sql = "SELECT pu.tajuk, pu.stride_id,  pu.bilangan_contoh, CONCAT(app.name, ', ', app.address) AS pemohon,
                   pu.tarikh_terima_surat, ujian.tarikh_keputusan, ujian.totalTestsCount, ujian.totalSampleCount,
				   ujian.analysts , ujian.startdate, lbp.nama AS bahagian, lup.nama AS unit
            FROM permohonan_ujian pu
            JOIN applicants app ON pu.applicant_id = app.id
            JOIN rekod_ujian ujian ON pu.stride_id = ujian.stride_id
			JOIN lookup_bahagian_pengguna lbp ON pu.ownership = lbp.id
			JOIN lookup_unit_pengguna lup ON pu.unit_ownership = lup.id
            WHERE pu.tarikh_terima_surat >= ? AND pu.tarikh_terima_surat <= ?
			AND ujian.tarikh_keputusan IS NOT NULL
				AND pu.application_id IN ('3')
            ORDER BY pu.tarikh_terima_surat ASC";
    $stmt = $conn->prepare($sql);
    $start_sql = to_sql_date($startdate);
    $end_sql = to_sql_date($enddate);
    $stmt->bind_param("ss", $start_sql, $end_sql);
    $stmt->execute();
    $result = $stmt->get_result();

    // Start Excel
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();


    // Header row
    $headers = [
        "BIL.",
		"STRIDE ID",
        "PERKARA",
        "KUANTITI SAMPEL",
        "BILANGAN PENGUJIAN",
        // "JUMLAH PENGUJIAN SEBENAR",
        "NAMA DAN ALAMAT PENGIRIM",
				"BAHAGIAN",
				"UNIT",
        // "TARIKH SURAT DIKELUARKAN OLEH PENGIRIM",
        "TARIKH SURAT TERIMA DI BAHAGIAN",
        "PEGAWAI INCAJ & AHLI YANG TERLIBAT",
        "TARIKH MULA PENGUJIAN",
        "TARIKH SIAP  PENGUJIAN DAN LAPORAN",
        "BILANGAN HARI PENGUJIAN DAN LAPORAN DISIAPKAN",
        "ULASAN"
    ];
    $sheet->fromArray($headers, NULL, 'A1');
	
	

    $rowNum = 2;
    $bil = 1;

    while ($row = $result->fetch_assoc()) {
        // Format dates
        $tarikh_terima_surat = $row['tarikh_terima_surat'] ? date('d-m-Y', strtotime($row['tarikh_terima_surat'])) : '';
        $tarikh_keputusan = $row['tarikh_keputusan'] ? date('d-m-Y', strtotime($row['tarikh_keputusan'])) : '';
		$tarikh_pengujian = $row['startdate'] ? date('d-m-Y', strtotime($row['startdate'])) : '';


 
        // Calculate day difference
        // $days_diff = '';
        // if ($row['tarikh_terima_surat'] && $row['tarikh_keputusan']) {
            // $dt1 = new DateTime($row['tarikh_terima_surat']);
            // $dt2 = new DateTime($row['tarikh_keputusan']);
            // $days_diff = $dt1->diff($dt2)->days;
        // }
		
				    $days_diff = countBusinessDays($row['tarikh_terima_surat'], $row['tarikh_keputusan']);


        $sheet->fromArray([
            $bil,
			$row['stride_id'],
            $row['tajuk'],
            $row['totalSampleCount'],
            $row['totalTestsCount'],  // BILANGAN PENGUJIAN
            // '', // JUMLAH PENGUJIAN SEBENAR
            $row['pemohon'],
			$row['bahagian'],
			$row['unit'],
            // '', // TARIKH SURAT DIKELUARKAN OLEH PENGIRIM
            $tarikh_terima_surat,
            $row['analysts'], // PEGAWAI INCAJ & AHLI YANG TERLIBAT
            $tarikh_pengujian , //$row['startdate'], // TARIKH MULA PENGUJIAN
            $tarikh_keputusan,
            $days_diff,
            ''  // ULASAN
        ], NULL, 'A'.$rowNum); 

        $rowNum++;
        $bil++;
    }

$sheet->getStyle('A1:N1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
      ->getStartColor()->setRGB('FFFF00');
	  
	  // Apply border to all cells that have data (A1 to M{lastRow})
$lastRow = $rowNum - 1;

// Wrap text only for column B (PERKARA)
$sheet->getStyle('B2:B' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('E2:E' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('K2:K' . $lastRow)->getAlignment()->setWrapText(true);

//Wrap Title Tertentu
$sheet->getStyle('G1')->getAlignment()->setWrapText(true);
$sheet->getStyle('H1')->getAlignment()->setWrapText(true);
$sheet->getStyle('I1')->getAlignment()->setWrapText(true);
$sheet->getStyle('J1')->getAlignment()->setWrapText(true);
$sheet->getStyle('K1')->getAlignment()->setWrapText(true);
$sheet->getStyle('M1')->getAlignment()->setWrapText(true);


// Set column B to a fixed, wide width
$sheet->getColumnDimension('C')->setWidth(40); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('E')->setWidth(40); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('F')->setWidth(40); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('G')->setWidth(40); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('H')->setWidth(15); // You can try 40, 50, 60 as needed

$sheet->getColumnDimension('I')->setWidth(15); // You can try 40, 50, 60 as needed

$sheet->getColumnDimension('J')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('K')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('L')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('M')->setWidth(15); // You can try 40, 50, 60 as needed
$sheet->getColumnDimension('N')->setWidth(40); // You can try 40, 50, 60 as needed


// Limit row height to ~3 lines for all data rows
for ($i = 2; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}

// Auto-size columns C to M
foreach (range('C', 'H') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}


// ... your data insert loop here

// Add TOTAL row at the end
$totalRow = $rowNum; // $rowNum after last insert

$sheet->setCellValue('C' . $totalRow, 'TOTAL');
$sheet->setCellValue('D' . $totalRow, '=SUM(D2:D' . ($totalRow - 1) . ')');
$sheet->setCellValue('E' . $totalRow, '=SUM(E2:E' . ($totalRow - 1) . ')');
// $sheet->setCellValue('E' . $totalRow, '=SUM(E2:E' . ($totalRow - 1) . ')');

// Style total row
$sheet->getStyle('A' . $totalRow . ':E' . $totalRow)->applyFromArray([
    'fill' => [
        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
        'color' => ['rgb' => 'F4B084'], // Orange (Excel-style)
    ],
    'font' => [
        'bold' => true,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
        ],
    ],
]);
$sheet->getStyle('B' . $totalRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);



    // File name
    $nama_file = "Piagam_Ujian_Tender_" . date('Ymd_His') . ".xlsx";


	}

if ($tajuk == 'laporan3') { 




$conn->query("SET SESSION group_concat_max_len = 8192");

// Query your data
$sql = "
SELECT
    pu.stride_id,
    pllp.info_tajuk,
    pllp.rujukan_pelanggan,
    CONCAT(app.name, ', ', app.address) AS pemohon,
    DATE_FORMAT(pllp.tarikh_terima_surat, '%d-%m-%Y') AS tarikh_terima_surat,
    DATE_FORMAT(ppt.tarikh_mula_kerja, '%d-%m-%Y') AS tarikh_mula_kerja,
    DATE_FORMAT(ppt.tarikh_siap_kerja, '%d-%m-%Y') AS tarikh_siap_kerja,
    ppt.nombor_laporan,
    DATE_FORMAT(pllp.tarikh_surat_pengirim, '%d-%m-%Y') AS tarikh_surat_pengirim,
	lbp.nama AS bahagian,
	lup.nama AS unit,
	pu.status as 'StatusPermohonan', ru.totalTestsCount, ru.totalSampleCount,

    GROUP_CONCAT(
      DISTINCT CASE
        WHEN UPPER(TRIM(pa.ahli_peranan)) = 'KETUA TIM'
             AND UPPER(TRIM(COALESCE(pa.status))) = 'ACTIVE'
        THEN u.name
      END
      ORDER BY u.name SEPARATOR ', '
    ) AS ketua_tim,

    GROUP_CONCAT(
      DISTINCT CASE
        WHEN UPPER(TRIM(pa.ahli_peranan)) <> 'KETUA TIM'
             AND UPPER(TRIM(COALESCE(pa.status))) = 'ACTIVE'
        THEN u.name
      END
      ORDER BY u.name SEPARATOR ', '
    ) AS ahli_terlibat

FROM 
lookup_bahagian_pengguna lbp,
lookup_unit_pengguna lup,
permohonan_lain_lain pu
JOIN applicants app      ON pu.applicant_id = app.id
JOIN pll_permohonan pllp ON pu.stride_id = pllp.stride_id
LEFT JOIN pll_ahli pa    ON pa.stride_id = pu.stride_id
LEFT JOIN users u        ON u.id = pa.ahli_nama
LEFT JOIN pll_perincian_teknikal ppt ON ppt.stride_id = pu.stride_id
LEFT JOIN rekod_ujian ru ON ru.stride_id = pu.stride_id
WHERE 
pllp.bahagian = lbp.id
AND pllp.unit = lup.id
AND pllp.tarikh_terima_surat >= ?
  AND pllp.tarikh_terima_surat <= ?
  AND pu.application_id IN ('8')
  AND pu.status != 'DIBATALKAN'
GROUP BY pu.stride_id, pllp.info_tajuk, pllp.rujukan_pelanggan, pemohon,
         pllp.tarikh_terima_surat, pllp.tarikh_surat_pengirim
ORDER BY pllp.tarikh_terima_surat ASC;
";
$stmt = $conn->prepare($sql);
$start_sql = to_sql_date($startdate);
$end_sql   = to_sql_date($enddate);
$stmt->bind_param("ss", $start_sql, $end_sql);
$stmt->execute();
$result = $stmt->get_result();


    // Start Excel
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();


    // Header row
    $headers = [
        "BIL.",
		"STRIDE ID",
        "TAJUK",
        "NAMA DAN ALAMAT PENGIRIM",
        "TARIKH SURAT PELANGGAN",
        "NOMBOR RUJUKAN PELANGGAN",
        "TARIKH TERIMA SURAT DI STRIDE",
		"BAHAGIAN",
		"UNIT",
        "PEGAWAI BERTANGGUNGJAWAB",
        "AHLI TERLIBAT",
		"TARIKH MULA KERJA",
		"TARIKH SIAP KERJA",
		"NOMBOR LAPORAN",
		"STATUS",
		"BILANGAN HARI KERJA DISIAPKAN",
		"BILANGAN HARI LAPORAN DISIAPKAN",
		"KUANTITI SAMPEL",
		"BILANGAN PENGUJIAN",
        "ULASAN"
    ];
    $sheet->fromArray($headers, NULL, 'A1');
	
	

    $rowNum = 2;
    $bil = 1;

    while ($row = $result->fetch_assoc()) {
		
		 $tarikhSurat  = $row['tarikh_surat_pengirim'] ? date('d-m-Y', strtotime($row['tarikh_surat_pengirim'])) : '';
    $tarikhTerima = $row['tarikh_terima_surat']   ? date('d-m-Y', strtotime($row['tarikh_terima_surat']))   : '';
    $tarikhSiap   = $row['tarikh_siap_kerja']     ? date('d-m-Y', strtotime($row['tarikh_siap_kerja']))     : '';

    // Kira bilangan hari bekerja
    $hariKerja = countBusinessDays($row['tarikh_terima_surat'], $row['tarikh_siap_kerja']);

        
        $sheet->fromArray([
            $bil,
			$row['stride_id'],
            $row['info_tajuk'],
			$row['pemohon'],
			$row['tarikh_surat_pengirim'],
            $row['rujukan_pelanggan'],
			$row['tarikh_terima_surat'],
			$row['bahagian'],
			$row['unit'],
			$row['ketua_tim'] ?: '', //10
			$row['ahli_terlibat'] ?? '', //11
			$row['tarikh_mula_kerja'] ?? '',
			$row['tarikh_siap_kerja'] ?? '',
			$row['nombor_laporan'] ?? '',
			$row['StatusPermohonan'] ?? '',
			$hariKerja,
			$hariKerja,
			$row['totalSampleCount'] ?? '',
			$row['totalTestsCount'] ?? '',
			''
        ], NULL, 'A'.$rowNum);

        $rowNum++;
        $bil++;
    }

$sheet->getStyle('A1:T1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
      ->getStartColor()->setRGB('FFFF00');
	  
	  // Apply border to all cells that have data (A1 to M{lastRow})
$lastRow = $rowNum - 1;

// Wrap text only for column B (PERKARA)
$sheet->getStyle('B2:B' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('C2:C' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('O2:O' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('G2:G'.$lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('H2:H'.$lastRow)->getAlignment()->setWrapText(true);



//Wrap Title Tertentu
// $sheet->getStyle('C1')->getAlignment()->setWrapText(true);
$sheet->getStyle('D1')->getAlignment()->setWrapText(true);
$sheet->getStyle('E1')->getAlignment()->setWrapText(true);
$sheet->getStyle('F1')->getAlignment()->setWrapText(true);
$sheet->getStyle('G1')->getAlignment()->setWrapText(true);
$sheet->getStyle('M1')->getAlignment()->setWrapText(true);
$sheet->getStyle('B1')->getAlignment()->setWrapText(true);
$sheet->getStyle('G1')->getAlignment()->setWrapText(true);
$sheet->getStyle('H1')->getAlignment()->setWrapText(true);
$sheet->getStyle('P1')->getAlignment()->setWrapText(true);
$sheet->getStyle('Q1')->getAlignment()->setWrapText(true);

// Set column B to a fixed, wide width
$sheet->getColumnDimension('B')->setWidth(25); 
$sheet->getColumnDimension('C')->setWidth(40); 
$sheet->getColumnDimension('D')->setWidth(25); 
$sheet->getColumnDimension('E')->setWidth(25); 
$sheet->getColumnDimension('F')->setWidth(25); 
$sheet->getColumnDimension('G')->setWidth(25); 
$sheet->getColumnDimension('H')->setWidth(25); 
$sheet->getColumnDimension('I')->setWidth(15); 
$sheet->getColumnDimension('J')->setWidth(15); 
$sheet->getColumnDimension('K')->setWidth(15); 
$sheet->getColumnDimension('L')->setWidth(15); 
$sheet->getColumnDimension('M')->setWidth(15); 
$sheet->getColumnDimension('N')->setWidth(30); 
$sheet->getColumnDimension('T')->setWidth(40);
$sheet->getColumnDimension('P')->setWidth(15);
$sheet->getColumnDimension('Q')->setWidth(15);

$sheet->getStyle('R1')->getAlignment()->setWrapText(true);
$sheet->getStyle('S1')->getAlignment()->setWrapText(true);
$sheet->getColumnDimension('R')->setWidth(15);
$sheet->getColumnDimension('S')->setWidth(15);

// Limit row height to ~3 lines for all data rows
for ($i = 2; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}

// Auto-size columns C to M
foreach (range('I', 'O') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}



    // File name
    $nama_file = "Piagam_Siasatan_" . date('Ymd_His') . ".xlsx";


}


if ($tajuk == 'laporan4') { 




$conn->query("SET SESSION group_concat_max_len = 8192");

// Query your data
$sql = "
SELECT
    pu.stride_id,
    pllp.info_tajuk,
    pllp.rujukan_pelanggan,
    CONCAT(app.name, ', ', app.address) AS pemohon,
    DATE_FORMAT(pllp.tarikh_terima_surat, '%d-%m-%Y') AS tarikh_terima_surat,
    DATE_FORMAT(ppt.tarikh_mula_kerja, '%d-%m-%Y') AS tarikh_mula_kerja,
    DATE_FORMAT(ppt.tarikh_siap_kerja, '%d-%m-%Y') AS tarikh_siap_kerja,
    ppt.nombor_laporan,
    DATE_FORMAT(pllp.tarikh_surat_pengirim, '%d-%m-%Y') AS tarikh_surat_pengirim,
	lbp.nama AS bahagian,
	lup.nama AS unit,
	pu.status as 'StatusPermohonan',ru.totalTestsCount, ru.totalSampleCount,

    -- Ketua Tim (status mesti Active)
    GROUP_CONCAT(
        DISTINCT CASE 
            WHEN UPPER(TRIM(pa.ahli_peranan)) = 'KETUA TIM'
                 AND UPPER(TRIM(COALESCE(pa.status))) = 'ACTIVE'
            THEN u.name 
        END
        ORDER BY u.name SEPARATOR ', '
    ) AS ketua_tim,

    -- Ahli terlibat (bukan Ketua Tim, status mesti Active)
    GROUP_CONCAT(
        DISTINCT CASE 
            WHEN UPPER(TRIM(pa.ahli_peranan)) <> 'KETUA TIM'
                 AND UPPER(TRIM(COALESCE(pa.status))) = 'ACTIVE'
            THEN u.name 
        END
        ORDER BY u.name SEPARATOR ', '
    ) AS ahli_terlibat

FROM 
lookup_bahagian_pengguna lbp,
lookup_unit_pengguna lup,
permohonan_lain_lain pu
JOIN applicants app      ON pu.applicant_id = app.id
JOIN pll_permohonan pllp ON pu.stride_id = pllp.stride_id
LEFT JOIN pll_ahli pa    ON pa.stride_id = pu.stride_id
LEFT JOIN users u        ON u.id = pa.ahli_nama
LEFT JOIN pll_perincian_teknikal ppt ON ppt.stride_id = pu.stride_id
LEFT JOIN rekod_ujian ru ON ru.stride_id = pu.stride_id
WHERE
pllp.bahagian = lbp.id
AND pllp.unit = lup.id 
AND pllp.tarikh_terima_surat >= ?
  AND pllp.tarikh_terima_surat <= ?
  AND pu.application_id IN ('9')
  AND pu.status != 'DIBATALKAN'

GROUP BY pu.stride_id, pllp.info_tajuk, pllp.rujukan_pelanggan, pemohon,
         pllp.tarikh_terima_surat, pllp.tarikh_surat_pengirim

ORDER BY pllp.tarikh_terima_surat ASC
";

$stmt = $conn->prepare($sql);
$start_sql = to_sql_date($startdate);
$end_sql   = to_sql_date($enddate);
$stmt->bind_param("ss", $start_sql, $end_sql);
$stmt->execute();
$result = $stmt->get_result();


    // Start Excel
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();


    // Header row
    $headers = [
        "BIL.",
		"STRIDE ID",
        "TAJUK",
        "NAMA DAN ALAMAT PENGIRIM",
        "TARIKH SURAT PELANGGAN",
        "NOMBOR RUJUKAN PELANGGAN",
        "TARIKH TERIMA SURAT DI STRIDE",
		"BAHAGIAN",
		"UNIT",
        "PEGAWAI BERTANGGUNGJAWAB",
        "AHLI TERLIBAT",
		"TARIKH MULA KERJA",
		"TARIKH SIAP KERJA",
		"NOMBOR LAPORAN",
		"STATUS",
		"BILANGAN HARI KERJA DISIAPKAN",
		"BILANGAN HARI LAPORAN DISIAPKAN",
		"KUANTITI SAMPEL",
		"BILANGAN PENGUJIAN",
        "ULASAN (SEKIRANYA PELAKSANAAN MELEBIHI 3 BULAN)"
    ];
    $sheet->fromArray($headers, NULL, 'A1');
	
	

    $rowNum = 2;
    $bil = 1;

    while ($row = $result->fetch_assoc()) {
		
		 $tarikhSurat  = $row['tarikh_surat_pengirim'] ? date('d-m-Y', strtotime($row['tarikh_surat_pengirim'])) : '';
    $tarikhTerima = $row['tarikh_terima_surat']   ? date('d-m-Y', strtotime($row['tarikh_terima_surat']))   : '';
    $tarikhSiap   = $row['tarikh_siap_kerja']     ? date('d-m-Y', strtotime($row['tarikh_siap_kerja']))     : '';

    // Kira bilangan hari bekerja
    $hariKerja = countBusinessDays($row['tarikh_terima_surat'], $row['tarikh_siap_kerja']);

        
        $sheet->fromArray([
            $bil,
			$row['stride_id'],
            $row['info_tajuk'],
			$row['pemohon'],
			$row['tarikh_surat_pengirim'],
            $row['rujukan_pelanggan'],
			$row['tarikh_terima_surat'],
			$row['bahagian'],
			$row['unit'],
			$row['ketua_tim'] ?: '',
			$row['ahli_terlibat'] ?? '', 
			$row['tarikh_mula_kerja'] ?? '',
			$row['tarikh_siap_kerja'] ?? '',
			$row['nombor_laporan'] ?? '',
			$row['StatusPermohonan'] ?? '',
			$hariKerja,
			$hariKerja,
			$row['totalSampleCount'] ?? '',
			$row['totalTestsCount'] ?? '',
			''
        ], NULL, 'A'.$rowNum);

        $rowNum++;
        $bil++;
    }

$sheet->getStyle('A1:T1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
      ->getStartColor()->setRGB('FFFF00');
	  
	  // Apply border to all cells that have data (A1 to M{lastRow})
$lastRow = $rowNum - 1;

// Wrap text only for column B (PERKARA)
$sheet->getStyle('B2:B' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('C2:C' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('O2:O' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('G2:G'.$lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('H2:H'.$lastRow)->getAlignment()->setWrapText(true);



//Wrap Title Tertentu
// $sheet->getStyle('C1')->getAlignment()->setWrapText(true);
$sheet->getStyle('D1')->getAlignment()->setWrapText(true);
$sheet->getStyle('E1')->getAlignment()->setWrapText(true);
$sheet->getStyle('F1')->getAlignment()->setWrapText(true);
$sheet->getStyle('G1')->getAlignment()->setWrapText(true);
$sheet->getStyle('M1')->getAlignment()->setWrapText(true);
$sheet->getStyle('B1')->getAlignment()->setWrapText(true);
$sheet->getStyle('G1')->getAlignment()->setWrapText(true);
$sheet->getStyle('H1')->getAlignment()->setWrapText(true);
$sheet->getStyle('I1')->getAlignment()->setWrapText(true);
$sheet->getStyle('P1')->getAlignment()->setWrapText(true);
$sheet->getStyle('Q1')->getAlignment()->setWrapText(true);

// Set column B to a fixed, wide width
$sheet->getColumnDimension('B')->setWidth(25); 
$sheet->getColumnDimension('C')->setWidth(40); 
$sheet->getColumnDimension('D')->setWidth(40); 
$sheet->getColumnDimension('E')->setWidth(25); 
$sheet->getColumnDimension('F')->setWidth(25); 
$sheet->getColumnDimension('G')->setWidth(25); 
$sheet->getColumnDimension('H')->setWidth(25); 
$sheet->getColumnDimension('I')->setWidth(15); 
$sheet->getColumnDimension('J')->setWidth(15); 
$sheet->getColumnDimension('K')->setWidth(15); 
$sheet->getColumnDimension('L')->setWidth(15); 
$sheet->getColumnDimension('M')->setWidth(15); 
$sheet->getColumnDimension('N')->setWidth(30);
$sheet->getColumnDimension('T')->setWidth(50);
$sheet->getColumnDimension('P')->setWidth(15);
$sheet->getColumnDimension('Q')->setWidth(15);

$sheet->getStyle('R1')->getAlignment()->setWrapText(true);
$sheet->getStyle('S1')->getAlignment()->setWrapText(true);
$sheet->getColumnDimension('R')->setWidth(15);
$sheet->getColumnDimension('S')->setWidth(15);


// Limit row height to ~3 lines for all data rows
for ($i = 2; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}

// Auto-size columns C to M
foreach (range('C', 'O') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}



    // File name
    $nama_file = "Piagam_Kajian_Kes_" . date('Ymd_His') . ".xlsx";


}


if ($tajuk == 'laporan5') { 




$conn->query("SET SESSION group_concat_max_len = 8192");

// Query your data
$sql = "
SELECT
    pu.stride_id,
    pllp.info_tajuk,
    pllp.rujukan_pelanggan,
    CONCAT(app.name, ', ', app.address) AS pemohon,
    pllp.tarikh_terima_surat,
    ppt.tarikh_mula_kerja,
    ppt.tarikh_siap_kerja,
    ppt.nombor_laporan,
		lbp.nama AS bahagian,
	lup.nama AS unit,
    pllp.tarikh_surat_pengirim, pu.status as 'StatusPermohonan',
	 ru.totalTestsCount, ru.totalSampleCount,

    -- Ketua Tim (status mesti Active)
    GROUP_CONCAT(
        DISTINCT CASE 
            WHEN UPPER(TRIM(pa.ahli_peranan)) = 'KETUA TIM'
                 AND UPPER(TRIM(COALESCE(pa.status))) = 'ACTIVE'
            THEN u.name 
        END
        ORDER BY u.name SEPARATOR ', '
    ) AS ketua_tim,

    -- Ahli terlibat (bukan Ketua Tim, status mesti Active)
    GROUP_CONCAT(
        DISTINCT CASE 
            WHEN UPPER(TRIM(pa.ahli_peranan)) <> 'KETUA TIM'
                 AND UPPER(TRIM(COALESCE(pa.status))) = 'ACTIVE'
            THEN u.name 
        END
        ORDER BY u.name SEPARATOR ', '
    ) AS ahli_terlibat

FROM 
lookup_bahagian_pengguna lbp,
lookup_unit_pengguna lup,
permohonan_lain_lain pu
JOIN applicants app      ON pu.applicant_id = app.id
JOIN pll_permohonan pllp ON pu.stride_id = pllp.stride_id
LEFT JOIN pll_ahli pa    ON pa.stride_id = pu.stride_id
LEFT JOIN users u        ON u.id = pa.ahli_nama
LEFT JOIN pll_perincian_teknikal ppt ON ppt.stride_id = pu.stride_id
LEFT JOIN rekod_ujian ru ON ru.stride_id = pu.stride_id
WHERE pllp.tarikh_terima_surat >= ?
  AND pllp.tarikh_terima_surat <= ?
  AND pu.application_id IN ('3')
  AND pu.status != 'DIBATALKAN'
  AND pllp.bahagian = lbp.id
AND pllp.unit = lup.id 

GROUP BY pu.stride_id, pllp.info_tajuk, pllp.rujukan_pelanggan, pemohon,
         pllp.tarikh_terima_surat, pllp.tarikh_surat_pengirim

ORDER BY pllp.tarikh_terima_surat ASC
";

$stmt = $conn->prepare($sql);
$start_sql = to_sql_date($startdate);
$end_sql   = to_sql_date($enddate);
$stmt->bind_param("ss", $start_sql, $end_sql);
$stmt->execute();
$result = $stmt->get_result();


    // Start Excel
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();


    // Header row
    $headers = [
        "BIL.",
		"STRIDE ID",
        "TAJUK",
        "NAMA DAN ALAMAT PENGIRIM",
        "TARIKH SURAT PELANGGAN",
        "NOMBOR RUJUKAN PELANGGAN",
        "TARIKH TERIMA SURAT DI STRIDE",
		"BAHAGIAN YANG TERLIBAT",
		"UNIT YANG TERLIBAT",
        "PEGAWAI BERTANGGUNGJAWAB",
        "AHLI TERLIBAT",
		"TARIKH MULA KERJA",
		"TARIKH SIAP KERJA",
		"NOMBOR LAPORAN",
		"STATUS",
		"BILANGAN HARI KERJA DISIAPKAN",
		"BILANGAN HARI LAPORAN DISIAPKAN",
        "KUANTITI SAMPEL",
		"BILANGAN PENGUJIAN",
		"ULASAN (SEKIRANYA PELAKSANAAN MELEBIHI 3 BULAN)"
		
    ];
    $sheet->fromArray($headers, NULL, 'A1');
	
	

    $rowNum = 2;
    $bil = 1;

    while ($row = $result->fetch_assoc()) {
		
		 $tarikhSurat  = $row['tarikh_surat_pengirim'] ? date('d-m-Y', strtotime($row['tarikh_surat_pengirim'])) : '';
    $tarikhTerima = $row['tarikh_terima_surat']   ? date('d-m-Y', strtotime($row['tarikh_terima_surat']))   : '';
    $tarikhSiap   = $row['tarikh_siap_kerja']     ? date('d-m-Y', strtotime($row['tarikh_siap_kerja']))     : '';
 $tarikhMula   = $row['tarikh_mula_kerja']     ? date('d-m-Y', strtotime($row['tarikh_mula_kerja']))     : '';
    // Kira bilangan hari bekerja
    $hariKerja = countBusinessDays($row['tarikh_terima_surat'], $row['tarikh_siap_kerja']);

        
        $sheet->fromArray([
            $bil,
			 $row['stride_id'],
            $row['info_tajuk'],
			$row['pemohon'],
			$tarikhSurat ?? '',
            $row['rujukan_pelanggan'],
			$tarikhTerima ?? '',
			 $row['bahagian'],
			  $row['unit'],
			$row['ketua_tim'] ?: '',
			$row['ahli_terlibat'] ?? '', 
			$tarikhMula ?? '',
			$tarikhSiap ?? '',
			$row['nombor_laporan'] ?? '',
			$row['StatusPermohonan'] ?? '',
			$hariKerja,
			$hariKerja,
			$row['totalSampleCount'] ?? '',
			$row['totalTestsCount'] ?? '',
			''
        ], NULL, 'A'.$rowNum);

        $rowNum++;
        $bil++;
    }

$sheet->getStyle('A1:T1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
      ->getStartColor()->setRGB('FFFF00');
	  
	  // Apply border to all cells that have data (A1 to M{lastRow})
$lastRow = $rowNum - 1;

// Wrap text only for column tertentu
$sheet->getStyle('C2:C' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('D2:D' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('O2:O' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('G2:G'.$lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('H2:H'.$lastRow)->getAlignment()->setWrapText(true);



//Wrap Title Tertentu
$sheet->getStyle('C1')->getAlignment()->setWrapText(true);
$sheet->getStyle('D1')->getAlignment()->setWrapText(true);
$sheet->getStyle('E1')->getAlignment()->setWrapText(true);
$sheet->getStyle('F1')->getAlignment()->setWrapText(true);
$sheet->getStyle('G1')->getAlignment()->setWrapText(true);
$sheet->getStyle('H1')->getAlignment()->setWrapText(true);
$sheet->getStyle('I1')->getAlignment()->setWrapText(true);
$sheet->getStyle('M1')->getAlignment()->setWrapText(true);
$sheet->getStyle('B1')->getAlignment()->setWrapText(true);
$sheet->getStyle('G')->getAlignment()->setWrapText(true);
$sheet->getStyle('H')->getAlignment()->setWrapText(true);
$sheet->getStyle('P')->getAlignment()->setWrapText(true);
$sheet->getStyle('Q')->getAlignment()->setWrapText(true);
$sheet->getStyle('R')->getAlignment()->setWrapText(true);
$sheet->getStyle('S')->getAlignment()->setWrapText(true);
$sheet->getStyle('T')->getAlignment()->setWrapText(true);


// Set column B to a fixed, wide width
$sheet->getColumnDimension('B')->setWidth(15); 
$sheet->getColumnDimension('C')->setWidth(50); 
$sheet->getColumnDimension('D')->setWidth(50);
$sheet->getColumnDimension('E')->setWidth(15); 
$sheet->getColumnDimension('F')->setWidth(15); 
$sheet->getColumnDimension('G')->setWidth(15); 
$sheet->getColumnDimension('H')->setWidth(15); 
$sheet->getColumnDimension('I')->setWidth(15); 
$sheet->getColumnDimension('J')->setWidth(15); 
$sheet->getColumnDimension('K')->setWidth(15); 
$sheet->getColumnDimension('L')->setWidth(15); 
$sheet->getColumnDimension('M')->setWidth(30); 
$sheet->getColumnDimension('P')->setWidth(15); 
$sheet->getColumnDimension('Q')->setWidth(15); 
$sheet->getColumnDimension('R')->setWidth(15); 
$sheet->getColumnDimension('S')->setWidth(15); 
$sheet->getColumnDimension('T')->setWidth(30); 

// Limit row height to ~3 lines for all data rows
for ($i = 2; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}

// Auto-size columns C to M
foreach (range('J', 'O') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}



    // File name
    $nama_file = "Piagam_PDI_" . date('Ymd_His') . ".xlsx";


}

if ($tajuk == 'laporan6') { 




$conn->query("SET SESSION group_concat_max_len = 8192");

// Query your data
$sql = "
SELECT
    pu.stride_id,
    pllp.info_tajuk,
    pllp.rujukan_pelanggan,
    CONCAT(app.name, ', ', app.address) AS pemohon,
    pllp.tarikh_terima_surat,
    ppt.tarikh_mula_kerja,
    ppt.tarikh_siap_kerja,
    ppt.nombor_laporan,
		lbp.nama AS bahagian,
	lup.nama AS unit,
    pllp.tarikh_surat_pengirim, pu.status as 'StatusPermohonan',
	ru.totalTestsCount, ru.totalSampleCount,
    -- Ketua Tim (status mesti Active)
    GROUP_CONCAT(
        DISTINCT CASE 
            WHEN UPPER(TRIM(pa.ahli_peranan)) = 'KETUA TIM'
                 AND UPPER(TRIM(COALESCE(pa.status))) = 'ACTIVE'
            THEN u.name 
        END
        ORDER BY u.name SEPARATOR ', '
    ) AS ketua_tim,

    -- Ahli terlibat (bukan Ketua Tim, status mesti Active)
    GROUP_CONCAT(
        DISTINCT CASE 
            WHEN UPPER(TRIM(pa.ahli_peranan)) <> 'KETUA TIM'
                 AND UPPER(TRIM(COALESCE(pa.status))) = 'ACTIVE'
            THEN u.name 
        END
        ORDER BY u.name SEPARATOR ', '
    ) AS ahli_terlibat

FROM 
lookup_bahagian_pengguna lbp,
lookup_unit_pengguna lup,
permohonan_lain_lain pu
JOIN applicants app      ON pu.applicant_id = app.id
JOIN pll_permohonan pllp ON pu.stride_id = pllp.stride_id
LEFT JOIN pll_ahli pa    ON pa.stride_id = pu.stride_id
LEFT JOIN users u        ON u.id = pa.ahli_nama
LEFT JOIN pll_perincian_teknikal ppt ON ppt.stride_id = pu.stride_id
LEFT JOIN rekod_ujian ru ON ru.stride_id = pu.stride_id
WHERE pllp.tarikh_terima_surat >= ?
  AND pllp.tarikh_terima_surat <= ?
  AND pu.application_id IN ('4')
  AND pu.status != 'DIBATALKAN'
  AND pllp.bahagian = lbp.id
AND pllp.unit = lup.id 

GROUP BY pu.stride_id, pllp.info_tajuk, pllp.rujukan_pelanggan, pemohon,
         pllp.tarikh_terima_surat, pllp.tarikh_surat_pengirim

ORDER BY pllp.tarikh_terima_surat ASC
";

$stmt = $conn->prepare($sql);
$start_sql = to_sql_date($startdate);
$end_sql   = to_sql_date($enddate);
$stmt->bind_param("ss", $start_sql, $end_sql);
$stmt->execute();
$result = $stmt->get_result();


    // Start Excel
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();


    // Header row
    $headers = [
        "BIL.",
		"STRIDE ID",
        "TAJUK",
        "NAMA DAN ALAMAT PENGIRIM",
        "TARIKH SURAT PELANGGAN",
        "NOMBOR RUJUKAN PELANGGAN",
        "TARIKH TERIMA SURAT DI STRIDE",
		"BAHAGIAN YANG TERLIBAT",
		"UNIT YANG TERLIBAT",
        "PEGAWAI BERTANGGUNGJAWAB",
        "AHLI TERLIBAT",
		"TARIKH MULA KERJA",
		"TARIKH SIAP KERJA",
		"NOMBOR LAPORAN",
		"STATUS",
		"BILANGAN HARI KERJA DISIAPKAN",
		"BILANGAN HARI LAPORAN DISIAPKAN",
		 "KUANTITI SAMPEL",
		"BILANGAN PENGUJIAN",
        "ULASAN (SEKIRANYA PELAKSANAAN MELEBIHI 3 BULAN)"
    ];
    $sheet->fromArray($headers, NULL, 'A1');
	
	

    $rowNum = 2;
    $bil = 1;

    while ($row = $result->fetch_assoc()) {
		
		 $tarikhSurat  = $row['tarikh_surat_pengirim'] ? date('d-m-Y', strtotime($row['tarikh_surat_pengirim'])) : '';
    $tarikhTerima = $row['tarikh_terima_surat']   ? date('d-m-Y', strtotime($row['tarikh_terima_surat']))   : '';
    $tarikhSiap   = $row['tarikh_siap_kerja']     ? date('d-m-Y', strtotime($row['tarikh_siap_kerja']))     : '';
	 $tarikhMula   = $row['tarikh_mula_kerja']     ? date('d-m-Y', strtotime($row['tarikh_mula_kerja']))     : '';

    // Kira bilangan hari bekerja
    $hariKerja = countBusinessDays($row['tarikh_terima_surat'], $row['tarikh_siap_kerja']);

        
        $sheet->fromArray([
            $bil,
			$row['stride_id'],
            $row['info_tajuk'],
			$row['pemohon'],
			$tarikhSurat ?? '',
            $row['rujukan_pelanggan'],
			$tarikhTerima ?? '',
			$row['bahagian'],
			$row['unit'],
			$row['ketua_tim'] ?: '',
			$row['ahli_terlibat'] ?? '', 
			$tarikhMula ?? '',
			$tarikhSiap ?? '',
			$row['nombor_laporan'] ?? '',
			$row['StatusPermohonan'] ?? '',
			$hariKerja,
			$hariKerja,
			$row['totalSampleCount'] ?? '',
			$row['totalTestsCount'] ?? '',
			''
        ], NULL, 'A'.$rowNum);

        $rowNum++;
        $bil++;
    }
	
	

$sheet->getStyle('A1:T1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
      ->getStartColor()->setRGB('FFFF00');
	  
	  // Apply border to all cells that have data (A1 to M{lastRow})
$lastRow = $rowNum - 1;

// Wrap text only for column tertentu
$sheet->getStyle('C2:C' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('D2:D' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('O2:O' . $lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('G2:G'.$lastRow)->getAlignment()->setWrapText(true);
$sheet->getStyle('H2:H'.$lastRow)->getAlignment()->setWrapText(true);



//Wrap Title Tertentu
$sheet->getStyle('C1')->getAlignment()->setWrapText(true);
$sheet->getStyle('D1')->getAlignment()->setWrapText(true);
$sheet->getStyle('E1')->getAlignment()->setWrapText(true);
$sheet->getStyle('F1')->getAlignment()->setWrapText(true);
$sheet->getStyle('G1')->getAlignment()->setWrapText(true);
$sheet->getStyle('H1')->getAlignment()->setWrapText(true);
$sheet->getStyle('I1')->getAlignment()->setWrapText(true);
$sheet->getStyle('M1')->getAlignment()->setWrapText(true);
$sheet->getStyle('B1')->getAlignment()->setWrapText(true);
$sheet->getStyle('G')->getAlignment()->setWrapText(true);
$sheet->getStyle('H')->getAlignment()->setWrapText(true);
$sheet->getStyle('P')->getAlignment()->setWrapText(true);
$sheet->getStyle('Q')->getAlignment()->setWrapText(true);
$sheet->getStyle('R')->getAlignment()->setWrapText(true);
$sheet->getStyle('S')->getAlignment()->setWrapText(true);
$sheet->getStyle('T')->getAlignment()->setWrapText(true);


// Set column B to a fixed, wide width
$sheet->getColumnDimension('B')->setWidth(15); 
$sheet->getColumnDimension('C')->setWidth(50); 
$sheet->getColumnDimension('D')->setWidth(50);
$sheet->getColumnDimension('E')->setWidth(15); 
$sheet->getColumnDimension('F')->setWidth(15); 
$sheet->getColumnDimension('G')->setWidth(15); 
$sheet->getColumnDimension('H')->setWidth(15); 
$sheet->getColumnDimension('I')->setWidth(15); 
$sheet->getColumnDimension('J')->setWidth(15); 
$sheet->getColumnDimension('K')->setWidth(15); 
$sheet->getColumnDimension('L')->setWidth(15); 
$sheet->getColumnDimension('M')->setWidth(30); 
$sheet->getColumnDimension('P')->setWidth(15); 
$sheet->getColumnDimension('Q')->setWidth(15); 
$sheet->getColumnDimension('R')->setWidth(15); 
$sheet->getColumnDimension('S')->setWidth(15); 
$sheet->getColumnDimension('T')->setWidth(30); 

// Limit row height to ~3 lines for all data rows
for ($i = 2; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}

// Auto-size columns C to M
foreach (range('J', 'O') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}



    // File name
    $nama_file = "Piagam_FAT_" . date('Ymd_His') . ".xlsx";


}

if ($tajuk == 'laporan7') { }

// Output Excel
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $nama_file . '"');
header('Cache-Control: max-age=0');
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;