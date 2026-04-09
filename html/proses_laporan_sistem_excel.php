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
$bahagian_id = filter_input(INPUT_POST, "bahagian_id", FILTER_SANITIZE_SPECIAL_CHARS);

$sql = "SELECT nama FROM lookup_bahagian_pengguna WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $bahagian_id); // id = integer
$stmt->execute();
$result = $stmt->get_result();

$row = $result->fetch_assoc();
$bahagian = strtoupper($row['nama'] ?? '');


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



$start_sql = to_sql_date($startdate);
$end_sql = to_sql_date($enddate);


// MULA : Laporan Bahagian Mengikut Jenis Aktiviti Ujian
if ($tajuk == 'report1') {

	
	if($bahagian_id == '0') {
		
			$title = "LAPORAN MENGIKUT KATEGORI UJIAN SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
	
			$sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk, 
			CONCAT(b.name, ' / ', b.company_name) AS Pemohon, c.totalTestsCount, c.totalSampleCount
			FROM permohonan_ujian a
			LEFT JOIN rekod_ujian c 
				ON c.stride_id = a.stride_id
			JOIN applicants b 
				ON a.applicant_id = b.id
			JOIN lookup_jenis_ujian d 
				ON a.application_id = d.id
			WHERE a.tarikh_terima_surat BETWEEN ? AND ?
			ORDER BY d.id ASC";



			$stmt = $conn->prepare($sql);
			$stmt->bind_param("ss", $start_sql, $end_sql);
	} else {
		
			$title = "LAPORAN MENGIKUT KATEGORI UJIAN BAGI $bahagian BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk, 
			CONCAT(b.name, ' / ', b.company_name) AS Pemohon, c.totalTestsCount, c.totalSampleCount
			FROM permohonan_ujian a
			LEFT JOIN rekod_ujian c 
				ON c.stride_id = a.stride_id
			JOIN applicants b 
				ON a.applicant_id = b.id
			JOIN lookup_jenis_ujian d 
				ON a.application_id = d.id
			WHERE a.tarikh_terima_surat BETWEEN ? AND ?
			AND a.ownership = ?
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
// MULAKAN FAIL EXCEL
// ============================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ============================================
// TAJUK BESAR DI ROW 1
// ============================================



$sheet->setCellValue('A1', $title);

// Merge A1 hingga G1 (ikut jumlah kolum sebenar)
$sheet->mergeCells('A1:G1');

// Styling tajuk kerajaan
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
$sheet->getStyle('A1')->getAlignment()
    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

$sheet->getRowDimension(1)->setRowHeight(28);

 
// ============================================
// BARIS HEADER DI ROW 3
// ============================================

$headers = [
    "BIL.",
    "STRIDE ID",
    "KATEGORI",
    "TAJUK",
    "NAMA PEMOHON / SYARIKAT",
    "JUMLAH SAMPEL",
    "JUMLAH PENGUJIAN"
];

// Masukkan header bermula A3
$sheet->fromArray($headers, NULL, 'A3');

// Warna kuning JPJ/MOE style 😄
$sheet->getStyle('A3:G3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('FFFF00');

// Bold header
$sheet->getStyle('A3:G3')->getFont()->setBold(true);

// Border header
$sheet->getStyle('A3:G3')->getBorders()->getAllBorders()
    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);


// ============================================
// MASUKKAN DATA (ROW BERMULA 4)
// ============================================

$rowNum = 4;
$bil = 1;

while ($row = $result->fetch_assoc()) {

    $sheet->fromArray([
        $bil,
        $row['stride_id'],
        $row['Kategori'],
        $row['tajuk'],
        $row['Pemohon'],
        $row['totalSampleCount'],
        $row['totalTestsCount']
    ], NULL, 'A'.$rowNum);

    // Border untuk setiap row
    $sheet->getStyle('A'.$rowNum.':G'.$rowNum)->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $rowNum++;
    $bil++;
}

// Last row index
$lastRow = $rowNum - 1;


// ============================================
// WRAP TEXT KOLOM TERTENTU
// ============================================

$sheet->getStyle('D4:D'.$lastRow)->getAlignment()->setWrapText(true); // Tajuk
$sheet->getStyle('E4:E'.$lastRow)->getAlignment()->setWrapText(true); // Pemohon

// Wrap header sampel & pengujian
$sheet->getStyle('F3:G3')->getAlignment()->setWrapText(true);


// ============================================
// SAIZ KOLOM
// ============================================

$sheet->getColumnDimension('A')->setWidth(6);   // BIL
$sheet->getColumnDimension('B')->setWidth(15);  // STRIDE ID
$sheet->getColumnDimension('C')->setWidth(18);  // KATEGORI
$sheet->getColumnDimension('D')->setWidth(50);  // TAJUK
$sheet->getColumnDimension('E')->setWidth(50);  // PEMOHON
$sheet->getColumnDimension('F')->setWidth(15);  // SAMPEL
$sheet->getColumnDimension('G')->setWidth(15);  // PENGUJIAN


// ============================================
// TINGGI ROW (3 LINE MAX)
//============================================

for ($i = 4; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}


// ============================================
// AUTO SIZE UNTUK KOLOM A–C
// ============================================

foreach (range('A', 'C') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}


// ============================================
// NAMA FAIL
// ============================================

$nama_file = "Laporan_Bahagian_Mengikut_Jenis_Aktiviti_Ujian_" . date('Ymd_His') . ".xlsx";


}
// TAMAT : Laporan Bahagian Mengikut Jenis Aktiviti Ujian


//MULA : Laporan Bahagian Mengikut Jenis Aktiviti Lain-Lain
if ($tajuk == 'report2') {

	
	if($bahagian_id == '0') {
		
			$title = "LAPORAN MENGIKUT KATEGORI LAIN-LAIN SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT a.stride_id, d.nama AS Kategori, a.tajuk, 
			CONCAT(b.name, ' / ', b.company_name) AS Pemohon, c.totalTestsCount, c.totalSampleCount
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
			CONCAT(b.name, ' / ', b.company_name) AS Pemohon, c.totalTestsCount, c.totalSampleCount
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
// MULAKAN FAIL EXCEL
// ============================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ============================================
// TAJUK BESAR DI ROW 1
// ============================================



$sheet->setCellValue('A1', $title);

// Merge A1 hingga G1 (ikut jumlah kolum sebenar)
$sheet->mergeCells('A1:G1');

// Styling tajuk kerajaan
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
$sheet->getStyle('A1')->getAlignment()
    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

$sheet->getRowDimension(1)->setRowHeight(28);

 
// ============================================
// BARIS HEADER DI ROW 3
// ============================================

$headers = [
    "BIL.",
    "STRIDE ID",
    "KATEGORI",
    "TAJUK",
    "NAMA PEMOHON / SYARIKAT",
    "JUMLAH SAMPEL",
    "JUMLAH PENGUJIAN"
];

// Masukkan header bermula A3
$sheet->fromArray($headers, NULL, 'A3');

// Warna kuning JPJ/MOE style 😄
$sheet->getStyle('A3:G3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('FFFF00');

// Bold header
$sheet->getStyle('A3:G3')->getFont()->setBold(true);

// Border header
$sheet->getStyle('A3:G3')->getBorders()->getAllBorders()
    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);


// ============================================
// MASUKKAN DATA (ROW BERMULA 4)
// ============================================

$rowNum = 4;
$bil = 1;

while ($row = $result->fetch_assoc()) {

    $sheet->fromArray([
        $bil,
        $row['stride_id'],
        $row['Kategori'],
        $row['tajuk'],
        $row['Pemohon'],
        $row['totalSampleCount'],
        $row['totalTestsCount']
    ], NULL, 'A'.$rowNum);

    // Border untuk setiap row
    $sheet->getStyle('A'.$rowNum.':G'.$rowNum)->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $rowNum++;
    $bil++;
}

// Last row index
$lastRow = $rowNum - 1;


// ============================================
// WRAP TEXT KOLOM TERTENTU
// ============================================

$sheet->getStyle('D4:D'.$lastRow)->getAlignment()->setWrapText(true); // Tajuk
$sheet->getStyle('E4:E'.$lastRow)->getAlignment()->setWrapText(true); // Pemohon

// Wrap header sampel & pengujian
$sheet->getStyle('F3:G3')->getAlignment()->setWrapText(true);


// ============================================
// SAIZ KOLOM
// ============================================

$sheet->getColumnDimension('A')->setWidth(6);   // BIL
$sheet->getColumnDimension('B')->setWidth(15);  // STRIDE ID
$sheet->getColumnDimension('C')->setWidth(18);  // KATEGORI
$sheet->getColumnDimension('D')->setWidth(50);  // TAJUK
$sheet->getColumnDimension('E')->setWidth(50);  // PEMOHON
$sheet->getColumnDimension('F')->setWidth(15);  // SAMPEL
$sheet->getColumnDimension('G')->setWidth(15);  // PENGUJIAN


// ============================================
// TINGGI ROW (3 LINE MAX)
//============================================

for ($i = 4; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}


// ============================================
// AUTO SIZE UNTUK KOLOM A–C
// ============================================

foreach (range('A', 'C') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}


// ============================================
// NAMA FAIL
// ============================================

$nama_file = "Laporan_Bahagian_Mengikut_Aktiviti_LainLain_" . date('Ymd_His') . ".xlsx";


}

// TAMAT : Laporan Bahagian Mengikut Jenis Aktiviti Lain-Lain 




//MULA : Laporan Perkhidmatan Teknikal
if ($tajuk == 'report3') {

	
	if($bahagian_id == '0') {
		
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
		
			$title = "LAPORAN PERKHIDMATAN TEKNIKAL BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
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
// MULAKAN FAIL EXCEL
// ============================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ============================================
// TAJUK BESAR DI ROW 1
// ============================================



$sheet->setCellValue('A1', $title);

// Merge A1 hingga G1 (ikut jumlah kolum sebenar)
$sheet->mergeCells('A1:C1');

// Styling tajuk kerajaan
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
$sheet->getStyle('A1')->getAlignment()
    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

$sheet->getRowDimension(1)->setRowHeight(28);

 
// ============================================
// BARIS HEADER DI ROW 3
// ============================================

$headers = [
    "BIL.",
    "BAHAGIAN",
    "BILANGAN PERMOHONAN"
];

// Masukkan header bermula A3
$sheet->fromArray($headers, NULL, 'A3');

// Warna kuning JPJ/MOE style 😄
$sheet->getStyle('A3:C3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('FFFF00');

// Bold header
$sheet->getStyle('A3:C3')->getFont()->setBold(true);

// Border header
$sheet->getStyle('A3:C3')->getBorders()->getAllBorders()
    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);


// ============================================
// MASUKKAN DATA (ROW BERMULA 4)
// ============================================

$rowNum = 4;
$bil = 1;

while ($row = $result->fetch_assoc()) {

    $sheet->fromArray([
        $bil,
        $row['nama'],
        $row['jumlah']
    ], NULL, 'A'.$rowNum);

    // Border untuk setiap row
    $sheet->getStyle('A'.$rowNum.':C'.$rowNum)->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $rowNum++;
    $bil++;
}

// Last row index
$lastRow = $rowNum - 1;


// ============================================
// WRAP TEXT KOLOM TERTENTU
// ============================================

$sheet->getStyle('B4:B'.$lastRow)->getAlignment()->setWrapText(true); // Bahagian


// Wrap header bilangan
$sheet->getStyle('C3:C3')->getAlignment()->setWrapText(true);


// ============================================
// SAIZ KOLOM
// ============================================

$sheet->getColumnDimension('A')->setWidth(6);   // BIL
$sheet->getColumnDimension('B')->setWidth(50);  // BAHAGIAN
$sheet->getColumnDimension('C')->setWidth(15);  // BILANGAN


// ============================================
// TINGGI ROW (3 LINE MAX)
//============================================

for ($i = 4; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}


// ============================================
// AUTO SIZE UNTUK KOLOM A–C
// ============================================

// foreach (range('A', 'C') as $col) {
    // $sheet->getColumnDimension($col)->setAutoSize(true);
// }


// ============================================
// NAMA FAIL
// ============================================

$nama_file = "Laporan_Perkhidmatan_Teknikal_" . date('Ymd_His') . ".xlsx";


}

// TAMAT : Laporan Perkhidmatan Teknikal 




//MULA : Laporan Perkhidmatan Teknikal Berbayar
if ($tajuk == 'report4') {

	
	if($bahagian_id == '0') {
		
			$title = "LAPORAN PERKHIDMATAN TEKNIKAL BERBAYAR SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT 
				e.nama 'Bahagian', d.nama 'Perkhidmatan', 
				FORMAT(SUM(c.quotation_amount), 2) AS 'JumlahSebutHarga',
				FORMAT(SUM(cc.jumlah), 2) AS 'JumlahBayaran'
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
		
			$title = "LAPORAN PERKHIDMATAN TEKNIKAL BERBAYAR BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT 
				e.nama 'Bahagian', d.nama 'Perkhidmatan', 
				FORMAT(SUM(c.quotation_amount), 2) AS 'JumlahSebutHarga',
				FORMAT(SUM(cc.jumlah), 2) AS 'JumlahBayaran'
				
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
// MULAKAN FAIL EXCEL
// ============================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ============================================
// TAJUK BESAR DI ROW 1
// ============================================



$sheet->setCellValue('A1', $title);

// Merge A1 hingga G1 (ikut jumlah kolum sebenar)
$sheet->mergeCells('A1:E1');

// Styling tajuk kerajaan
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
$sheet->getStyle('A1')->getAlignment()
    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

$sheet->getRowDimension(1)->setRowHeight(28);

 
// ============================================
// BARIS HEADER DI ROW 3
// ============================================

$headers = [
    "BIL.",
    "BAHAGIAN",
    "PERKHIDMATAN",
	"JUMLAH SEBUT HARGA",
	"JUMLAH BAYARAN"
];

// Masukkan header bermula A3
$sheet->fromArray($headers, NULL, 'A3');

// Warna kuning JPJ/MOE style 😄
$sheet->getStyle('A3:E3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('FFFF00');

// Bold header
$sheet->getStyle('A3:E3')->getFont()->setBold(true);

// Border header
$sheet->getStyle('A3:E3')->getBorders()->getAllBorders()
    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);


// ============================================
// MASUKKAN DATA (ROW BERMULA 4)
// ============================================

$rowNum = 4;
$bil = 1;

while ($row = $result->fetch_assoc()) {

    $sheet->fromArray([
        $bil,
        $row['Bahagian'],
        $row['Perkhidmatan'],
		$row['JumlahSebutHarga'],
		$row['JumlahBayaran']
    ], NULL, 'A'.$rowNum);

    // Border untuk setiap row
    $sheet->getStyle('A'.$rowNum.':E'.$rowNum)->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $rowNum++;
    $bil++;
}

// Last row index
$lastRow = $rowNum - 1;


// ============================================
// WRAP TEXT KOLOM TERTENTU
// ============================================

$sheet->getStyle('B4:B'.$lastRow)->getAlignment()->setWrapText(true); // Bahagian
$sheet->getStyle('C4:C'.$lastRow)->getAlignment()->setWrapText(true); // Perkhidmatan

// Wrap header bilangan
$sheet->getStyle('D3:D3')->getAlignment()->setWrapText(true);
$sheet->getStyle('E3:E3')->getAlignment()->setWrapText(true);

// ============================================
// SAIZ KOLOM
// ============================================

$sheet->getColumnDimension('A')->setWidth(6);   // BIL
$sheet->getColumnDimension('B')->setWidth(50);  // BAHAGIAN
$sheet->getColumnDimension('C')->setWidth(50);  // PERKHIDMATAN
$sheet->getColumnDimension('D')->setWidth(15);  // SEBUT HARGA
$sheet->getColumnDimension('E')->setWidth(15);  // BAYARAN

// ============================================
// TINGGI ROW (3 LINE MAX)
//============================================

for ($i = 4; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}


// ============================================
// AUTO SIZE UNTUK KOLOM A–C
// ============================================

// foreach (range('A', 'C') as $col) {
    // $sheet->getColumnDimension($col)->setAutoSize(true);
// }


// ============================================
// NAMA FAIL
// ============================================

$nama_file = "Laporan_Perkhidmatan_Teknikal_Berbayar_" . date('Ymd_His') . ".xlsx";


}

// TAMAT : Laporan Perkhidmatan Teknikal Berbayar


//MULA : Laporan Perkhidmatan Teknikal Tidak Berbayar
if ($tajuk == 'report5') {

	
	if($bahagian_id == '0') {
		
			$title = "LAPORAN PERKHIDMATAN TEKNIKAL TIDAK BERBAYAR SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT 
				e.nama 'Bahagian', d.nama 'Perkhidmatan', 
				'' AS 'BilanganCaj',
				FORMAT(aa.nilai_permohonan, 2) AS 'JumlahCajTidakBerbayar'
					
			FROM permohonan_lain_lain a
			LEFT JOIN pll_permohonan aa 
				ON aa.stride_id = a.stride_id 
				AND aa.tarikh_terima_surat BETWEEN ? AND ?
			JOIN applicants b 
				ON a.applicant_id = b.id
			JOIN lookup_jenis_perkhidmatan_lain d 
				ON a.application_id = d.id
			JOIN lookup_bahagian_pengguna e 
				ON aa.bahagian = e.id
			WHERE a.application_id IN (1,2,3,4,12)
			AND a.status_bayaran = 'PERCUMA'
			GROUP BY e.nama, d.nama
			ORDER BY e.id ASC;";

			$stmt = $conn->prepare($sql);
			$stmt->bind_param("ss", $start_sql, $end_sql);
	} else {
		
			$title = "LAPORAN PERKHIDMATAN TEKNIKAL TIDAK BERBAYAR BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT 
				e.nama 'Bahagian', d.nama 'Perkhidmatan', 
				'' AS 'Bilangan Caj',
				FORMAT(aa.nilai_permohonan, 2) AS 'Jumlah Caj Tidak Berbayar'
				FROM permohonan_lain_lain a
			LEFT JOIN pll_permohonan aa 
				ON aa.stride_id = a.stride_id 
				AND aa.tarikh_terima_surat BETWEEN ? AND ?
			JOIN applicants b 
				ON a.applicant_id = b.id
			JOIN lookup_jenis_perkhidmatan_lain d 
				ON a.application_id = d.id
			JOIN lookup_bahagian_pengguna e 
				ON aa.bahagian = e.id
			WHERE a.application_id IN (1,2,3,4,12)
			AND a.status_bayaran = 'PERCUMA'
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
// MULAKAN FAIL EXCEL
// ============================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ============================================
// TAJUK BESAR DI ROW 1
// ============================================



$sheet->setCellValue('A1', $title);

// Merge A1 hingga G1 (ikut jumlah kolum sebenar)
$sheet->mergeCells('A1:E1');

// Styling tajuk kerajaan
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
$sheet->getStyle('A1')->getAlignment()
    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

$sheet->getRowDimension(1)->setRowHeight(28);

 
// ============================================
// BARIS HEADER DI ROW 3
// ============================================

$headers = [
    "BIL.",
    "BAHAGIAN",
    "PERKHIDMATAN",
	"BILANGAN CAJ",
	"JUMLAH CAJ TIDAK BERBAYAR"
];

// Masukkan header bermula A3
$sheet->fromArray($headers, NULL, 'A3');

// Warna kuning JPJ/MOE style
$sheet->getStyle('A3:E3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('FFFF00');

// Bold header
$sheet->getStyle('A3:E3')->getFont()->setBold(true);

// Border header
$sheet->getStyle('A3:E3')->getBorders()->getAllBorders()
    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);


// ============================================
// MASUKKAN DATA (ROW BERMULA 4)
// ============================================

$rowNum = 4;
$bil = 1;

while ($row = $result->fetch_assoc()) {

    $sheet->fromArray([
        $bil,
        $row['Bahagian'],
        $row['Perkhidmatan'],
		$row['BilanganCaj'],
		$row['JumlahCajTidakBerbayar']
    ], NULL, 'A'.$rowNum);

    // Border untuk setiap row
    $sheet->getStyle('A'.$rowNum.':E'.$rowNum)->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $rowNum++;
    $bil++;
}

// Last row index
$lastRow = $rowNum - 1;


// ============================================
// WRAP TEXT KOLOM TERTENTU
// ============================================

$sheet->getStyle('B4:B'.$lastRow)->getAlignment()->setWrapText(true); // Bahagian
$sheet->getStyle('C4:C'.$lastRow)->getAlignment()->setWrapText(true); // Perkhidmatan

// Wrap header bilangan
$sheet->getStyle('D3:D3')->getAlignment()->setWrapText(true);
$sheet->getStyle('E3:E3')->getAlignment()->setWrapText(true);

// ============================================
// SAIZ KOLOM
// ============================================

$sheet->getColumnDimension('A')->setWidth(6);   // BIL
$sheet->getColumnDimension('B')->setWidth(50);  // BAHAGIAN
$sheet->getColumnDimension('C')->setWidth(50);  // PERKHIDMATAN
$sheet->getColumnDimension('D')->setWidth(15);  // SEBUT HARGA
$sheet->getColumnDimension('E')->setWidth(15);  // BAYARAN

// ============================================
// TINGGI ROW (3 LINE MAX)
//============================================

for ($i = 4; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}


// ============================================
// AUTO SIZE UNTUK KOLOM A–C
// ============================================

// foreach (range('A', 'C') as $col) {
    // $sheet->getColumnDimension($col)->setAutoSize(true);
// }


// ============================================
// NAMA FAIL
// ============================================

$nama_file = "Laporan_Perkhidmatan_Teknikal_Tidak_Berbayar_" . date('Ymd_His') . ".xlsx";


}

// TAMAT : Laporan Perkhidmatan Teknikal Tidak Berbayar



//MULA : Laporan Laporan Pengujian Tender
if ($tajuk == 'report6') {

	
	if($bahagian_id == '0') {
		
			$title = "LAPORAN PENGUJIAN TENDER SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT a.stride_id, concat(b.name,'/',b.company_name) name, 
					FORMAT(c.jumlah, 2) AS jumlah,                          
					DATE_FORMAT(c.tarikh_sah, '%d-%m-%Y') AS tarikhbayaran,  
					d.quotation_reference quote  
					FROM   
					permohonan_ujian as a, applicants as b, 
					senarai_sebut_harga as d
					LEFT JOIN  rekod_bayaran as c ON d.id_pembayaran = c.id
					AND d.quotation_reference = c.quotation_reference
					WHERE a.applicant_id = b.id
					AND a.stride_id = d.portal_id 
					AND a.tarikh_terima_surat BETWEEN ? AND ?
					AND a.application_id = 3
					ORDER BY a.tarikh_terima_surat asc;";

			$stmt = $conn->prepare($sql);
			$stmt->bind_param("ss", $start_sql, $end_sql);
	} else {
		
			$title = "LAPORAN PENGUJIAN TENDER BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT a.stride_id, concat(b.name,'/',b.company_name) name, 
					FORMAT(c.jumlah, 2) AS jumlah,                          
					DATE_FORMAT(c.tarikh_sah, '%d-%m-%Y') AS tarikhbayaran,  
					d.quotation_reference quote  
					FROM   
					permohonan_ujian as a, applicants as b, 
					senarai_sebut_harga as d
					LEFT JOIN  rekod_bayaran as c ON d.id_pembayaran = c.id
					AND d.quotation_reference = c.quotation_reference
					WHERE a.applicant_id = b.id
					AND a.stride_id = d.portal_id 
					AND a.tarikh_terima_surat BETWEEN ? AND ?
					AND a.application_id = 3
					AND a.ownership = ?
					ORDER BY a.tarikh_terima_surat asc;";

			$stmt = $conn->prepare($sql);
			$stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id); 
	}
		

// ============================================
// EXECUTE SQL
// ============================================

$stmt->execute();
$result = $stmt->get_result();

// ============================================
// MULAKAN FAIL EXCEL
// ============================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ============================================
// TAJUK BESAR DI ROW 1
// ============================================



$sheet->setCellValue('A1', $title);

// Merge A1 hingga G1 (ikut jumlah kolum sebenar)
$sheet->mergeCells('A1:F1');

// Styling tajuk kerajaan
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
$sheet->getStyle('A1')->getAlignment()
    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

$sheet->getRowDimension(1)->setRowHeight(28);

 
// ============================================
// BARIS HEADER DI ROW 3
// ============================================

$headers = [
    "BIL.",
    "NAMA/SYARIKAT",
    "STRIDE ID",
	"SEBUT HARGA TENDER",
	"TARIKH BAYAR",
	"JUMLAH BAYARAN"
];

// Masukkan header bermula A3
$sheet->fromArray($headers, NULL, 'A3');

// Warna kuning JPJ/MOE style
$sheet->getStyle('A3:F3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('FFFF00');

// Bold header
$sheet->getStyle('A3:F3')->getFont()->setBold(true);

// Border header
$sheet->getStyle('A3:F3')->getBorders()->getAllBorders()
    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);


// ============================================
// MASUKKAN DATA (ROW BERMULA 4)
// ============================================

$rowNum = 4;
$bil = 1;

while ($row = $result->fetch_assoc()) {

    $sheet->fromArray([
        $bil,
        $row['name'],
        $row['stride_id'],
		$row['quote'],
		$row['tarikhbayaran'],
		$row['jumlah']
    ], NULL, 'A'.$rowNum);

    // Border untuk setiap row
    $sheet->getStyle('A'.$rowNum.':F'.$rowNum)->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $rowNum++;
    $bil++;
}

// Last row index
$lastRow = $rowNum - 1;


// ============================================
// WRAP TEXT KOLOM TERTENTU
// ============================================

$sheet->getStyle('B4:B'.$lastRow)->getAlignment()->setWrapText(true); // Bahagian
$sheet->getStyle('C4:C'.$lastRow)->getAlignment()->setWrapText(true); // Perkhidmatan

// Wrap header bilangan
$sheet->getStyle('D3:D3')->getAlignment()->setWrapText(true);
$sheet->getStyle('E3:E3')->getAlignment()->setWrapText(true);
$sheet->getStyle('F3:F3')->getAlignment()->setWrapText(true);

// ============================================
// SAIZ KOLOM
// ============================================

$sheet->getColumnDimension('A')->setWidth(6);   // BIL
$sheet->getColumnDimension('B')->setWidth(50);  // NAMA PELANGGAN
$sheet->getColumnDimension('C')->setWidth(50);  // STRIDE ID
$sheet->getColumnDimension('D')->setWidth(15);  // SEBUT HARGA
$sheet->getColumnDimension('E')->setWidth(15);  // TARIKH BAYARAN
$sheet->getColumnDimension('F')->setWidth(15);  // BAYARAN

// ============================================
// TINGGI ROW (3 LINE MAX)
//============================================

for ($i = 4; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}


// ============================================
// AUTO SIZE UNTUK KOLOM A–C
// ============================================

// foreach (range('A', 'C') as $col) {
    // $sheet->getColumnDimension($col)->setAutoSize(true);
// }


// ============================================
// NAMA FAIL
// ============================================

$nama_file = "Laporan_Pengujian_Tender_" . date('Ymd_His') . ".xlsx";


}

// TAMAT : Laporan Laporan Pengujian Tender


//MULA : Laporan Pengujian Bukan Tender
if ($tajuk == 'report7') {

	
	if($bahagian_id == '0') {
		
			$title = "LAPORAN PENGUJIAN BUKAN TENDER SEMUA BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT a.stride_id, concat(b.name,'/',b.company_name) name, 
					FORMAT(c.jumlah, 2) AS jumlah,                          
					DATE_FORMAT(c.tarikh_sah, '%d-%m-%Y') AS tarikhbayaran,  
					d.quotation_reference quote  
					FROM   
					permohonan_ujian as a, applicants as b, 
					senarai_sebut_harga as d
					LEFT JOIN  rekod_bayaran as c ON d.id_pembayaran = c.id
					AND d.quotation_reference = c.quotation_reference
					WHERE a.applicant_id = b.id
					AND a.stride_id = d.portal_id 
					AND a.tarikh_terima_surat BETWEEN ? AND ?
					AND a.application_id IN (1,2)
					ORDER BY a.tarikh_terima_surat asc;";

			$stmt = $conn->prepare($sql); 
			$stmt->bind_param("ss", $start_sql, $end_sql);
	} else {
		
			$title = "LAPORAN PENGUJIAN BUKAN TENDER BAHAGIAN BAGI TARIKH $startdate HINGGA $enddate";
			
			$sql = "SELECT a.stride_id, concat(b.name,'/',b.company_name) name, 
					FORMAT(c.jumlah, 2) AS jumlah,                          
					DATE_FORMAT(c.tarikh_sah, '%d-%m-%Y') AS tarikhbayaran,  
					d.quotation_reference quote  
					FROM   
					permohonan_ujian as a, applicants as b, 
					senarai_sebut_harga as d
					LEFT JOIN  rekod_bayaran as c ON d.id_pembayaran = c.id
					AND d.quotation_reference = c.quotation_reference
					WHERE a.applicant_id = b.id
					AND a.stride_id = d.portal_id 
					AND a.tarikh_terima_surat BETWEEN ? AND ?
					AND a.application_id IN (1,2)
					AND a.ownership = ?
					ORDER BY a.tarikh_terima_surat asc;";

			$stmt = $conn->prepare($sql);
			$stmt->bind_param("sss", $start_sql, $end_sql, $bahagian_id); 
	}
		

// ============================================
// EXECUTE SQL
// ============================================

$stmt->execute();
$result = $stmt->get_result();

// ============================================
// MULAKAN FAIL EXCEL
// ============================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ============================================
// TAJUK BESAR DI ROW 1
// ============================================



$sheet->setCellValue('A1', $title);

// Merge A1 hingga G1 (ikut jumlah kolum sebenar)
$sheet->mergeCells('A1:F1');

// Styling tajuk kerajaan
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
$sheet->getStyle('A1')->getAlignment()
    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

$sheet->getRowDimension(1)->setRowHeight(28);

 
// ============================================
// BARIS HEADER DI ROW 3
// ============================================

$headers = [
    "BIL.",
    "NAMA/SYARIKAT",
    "STRIDE ID",
	"SEBUT HARGA",
	"TARIKH BAYAR",
	"JUMLAH BAYARAN"
];

// Masukkan header bermula A3
$sheet->fromArray($headers, NULL, 'A3');

// Warna kuning JPJ/MOE style
$sheet->getStyle('A3:F3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('FFFF00');

// Bold header
$sheet->getStyle('A3:F3')->getFont()->setBold(true);

// Border header
$sheet->getStyle('A3:F3')->getBorders()->getAllBorders()
    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);


// ============================================
// MASUKKAN DATA (ROW BERMULA 4)
// ============================================

$rowNum = 4;
$bil = 1;

while ($row = $result->fetch_assoc()) {

    $sheet->fromArray([
        $bil,
        $row['name'],
        $row['stride_id'],
		$row['quote'],
		$row['tarikhbayaran'],
		$row['jumlah']
    ], NULL, 'A'.$rowNum);

    // Border untuk setiap row
    $sheet->getStyle('A'.$rowNum.':F'.$rowNum)->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    $rowNum++;
    $bil++;
}

// Last row index
$lastRow = $rowNum - 1;


// ============================================
// WRAP TEXT KOLOM TERTENTU
// ============================================

$sheet->getStyle('B4:B'.$lastRow)->getAlignment()->setWrapText(true); // Bahagian
$sheet->getStyle('C4:C'.$lastRow)->getAlignment()->setWrapText(true); // Perkhidmatan

// Wrap header bilangan
$sheet->getStyle('D3:D3')->getAlignment()->setWrapText(true);
$sheet->getStyle('E3:E3')->getAlignment()->setWrapText(true);
$sheet->getStyle('F3:F3')->getAlignment()->setWrapText(true);

// ============================================
// SAIZ KOLOM
// ============================================

$sheet->getColumnDimension('A')->setWidth(6);   // BIL
$sheet->getColumnDimension('B')->setWidth(50);  // NAMA PELANGGAN
$sheet->getColumnDimension('C')->setWidth(50);  // STRIDE ID
$sheet->getColumnDimension('D')->setWidth(15);  // SEBUT HARGA
$sheet->getColumnDimension('E')->setWidth(15);  // TARIKH BAYARAN
$sheet->getColumnDimension('F')->setWidth(15);  // BAYARAN

// ============================================
// TINGGI ROW (3 LINE MAX)
//============================================

for ($i = 4; $i <= $lastRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(42);
}


// ============================================
// AUTO SIZE UNTUK KOLOM A–C
// ============================================

// foreach (range('A', 'C') as $col) {
    // $sheet->getColumnDimension($col)->setAutoSize(true);
// }


// ============================================
// NAMA FAIL
// ============================================

$nama_file = "Laporan_Pengujian_Tender_" . date('Ymd_His') . ".xlsx";


}

// TAMAT : Laporan Pengujian BUKAN Tender


// Output Excel
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $nama_file . '"');
header('Cache-Control: max-age=0');
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;


