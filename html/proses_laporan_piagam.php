<?php
require('fpdf/fpdf.php');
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

// Ambil input bulan & tahun
$bulan = (int)$_POST['bulan'];
$tahun = (int)$_POST['tahun'];

$total4 = (int)$_POST['spesifikasi_laksana'];
$capai4 = (int)$_POST['spesifikasi_laksana_capai'];

$achieve4 = round(($capai4 / $total4) * 100,2);

// $achieve1 = $total > 0 ? round(($capai / $total) * 100, 2) : 100;



// Tentukan bulan permohonan (3 bulan sebelum)
//$bulan_permohonan = $bulan - 3;
$bulan_permohonan = $bulan;
$tahun_permohonan = $tahun;
// if ($bulan_permohonan <= 0) {
    // $bulan_permohonan += 12;
    // $tahun_permohonan -= 1;
// }

// ==================== Row 1 (Permohonan Lain-lain) ====================
$sql = "
SELECT a.stride_id, b.tarikh_terima_surat, a.status, c.tarikh_siap_kerja
FROM permohonan_lain_lain a
JOIN pll_permohonan b ON a.stride_id = b.stride_id
JOIN pll_perincian_teknikal c ON a.stride_id = c.stride_id
WHERE a.application_id IN (8,9)
AND MONTH(b.tarikh_terima_surat) = ? 
AND YEAR(b.tarikh_terima_surat) = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $bulan_permohonan, $tahun_permohonan);
$stmt->execute();
$result = $stmt->get_result();

$total = 0; $capai = 0;
// while($row = $result->fetch_assoc()) {
    // $total++;
    // $tarikhMula = new DateTime($row['tarikh_terima_surat']);
    // $deadline = clone $tarikhMula;
    // $deadline->modify('+3 months');

    // if ($row['status'] === 'SELESAI' && !empty($row['tarikh_siap_kerja'])) {
        // $tarikhSiap = new DateTime($row['tarikh_siap_kerja']);
        // if ($tarikhSiap <= $deadline) $capai++;
    // }
// }
// $achieve1 = $total>0 ? round(($capai/$total)*100,2) : 100;

while($row = $result->fetch_assoc()) {
    // check tarikh terima ada
    if (!empty($row['tarikh_terima_surat'])) {
        $total++;
        $tarikhMula = new DateTime($row['tarikh_terima_surat']);
        $deadline = clone $tarikhMula;
        $deadline->modify('+3 months');

        // status mesti SELESAI + ada tarikh_siap_kerja
        if ($row['status'] === 'SELESAI' && !empty($row['tarikh_siap_kerja'])) {
            $tarikhSiap = new DateTime($row['tarikh_siap_kerja']);
            if ($tarikhSiap <= $deadline) {
                $capai++;
            }
        }
        // kalau tak ada tarikh_siap_kerja → automatik tak capai
    }
}

// kira % capai
$achieve1 = $total > 0 ? round(($capai / $total) * 100, 2) : 100;

// ==================== Row 2 (i) Non-tender 1,2 ====================
$sql = "
SELECT p.stride_id, p.tarikh_terima_surat, 
       r.totalTestsCount, r.totalSampleCount, r.tarikh_keputusan
FROM permohonan_ujian p
LEFT JOIN rekod_ujian r ON p.stride_id = r.stride_id
WHERE p.application_id IN (1,2)
AND MONTH(p.tarikh_terima_surat) = ? 
AND YEAR(p.tarikh_terima_surat) = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $bulan_permohonan, $tahun_permohonan);
$stmt->execute();
$res = $stmt->get_result();

$total12 = 0; 
$capai12 = 0; 
$pengujian12 = 0; 
$sampel2 = 0;

while ($row = $res->fetch_assoc()) {
    $total12++;
    $pengujian12 += (int)$row['totalTestsCount'];
    $sampel2 += (int)$row['totalSampleCount'];

    // pastikan tarikh_terima_surat valid
    if (!empty($row['tarikh_terima_surat'])) {
        $deadline = (new DateTime($row['tarikh_terima_surat']))->modify('+1 month');

        // check kalau tarikh_keputusan ada
        if (!empty($row['tarikh_keputusan'])) {
            $tarikhSiap = new DateTime($row['tarikh_keputusan']);
            if ($tarikhSiap <= $deadline) {
                $capai12++;
            }
        }
        // kalau kosong -> automatik tak capai
    } 
}

$achieve12 = $total12 > 0 ? round(($capai12 / $total12) * 100, 2) : 100;


// ==================== Row 2 (ii) Tender 3 ====================
$sql = "
SELECT p.stride_id, p.tarikh_terima_surat, 
r.totalTestsCount, r.totalSampleCount, r.tarikh_keputusan
FROM permohonan_ujian p
LEFT JOIN rekod_ujian r ON p.stride_id = r.stride_id
WHERE p.application_id = 3
AND MONTH(p.tarikh_terima_surat) = ? 
AND YEAR(p.tarikh_terima_surat) = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $bulan_permohonan, $tahun_permohonan);
$stmt->execute();
$res = $stmt->get_result();

$total3 = 0; 
$capai3 = 0; 
$pengujian3 = 0; 
$sampel3 = 0;

while ($row = $res->fetch_assoc()) {
    $total3++;
    $pengujian3 += (int)$row['totalTestsCount'];
    $sampel3 += (int)$row['totalSampleCount'];

    // Deadline = 45 hari lepas tarikh terima surat
    if (!empty($row['tarikh_terima_surat'])) {
        $deadline = (new DateTime($row['tarikh_terima_surat']))->modify('+45 days');
    } else {
        continue; // skip kalau tiada tarikh terima
    }

    // Check hanya kalau tarikh_keputusan wujud
    if (!empty($row['tarikh_keputusan'])) {
        $tarikhSiap = new DateTime($row['tarikh_keputusan']);
        if ($tarikhSiap <= $deadline) {
            $capai3++;
        }
    }
    // kalau kosong, automatik dianggap tak capai
} 
$achieve3 = $total3 > 0 ? round(($capai3/$total3)*100, 2) : 100;


// ==================== PDF CLASS ====================
class PDF extends FPDF {
    function NbLines($w, $txt) {
        $cw = &$this->CurrentFont['cw'];
        if ($w==0) $w = $this->w-$this->rMargin-$this->x;
        $wmax = ($w-2*$this->cMargin)*1000/$this->FontSize;
        $s = str_replace("\r",'',$txt);
        $nb = strlen($s);
        if($nb>0 && $s[$nb-1]=="\n") $nb--;
        $sep = -1; $i = 0; $j = 0; $l = 0; $nl = 1;
        while($i<$nb){
            $c = $s[$i];
            if($c=="\n"){ $i++; $sep=-1; $j=$i; $l=0; $nl++; continue; }
            if($c==' ') $sep=$i;
            $l += $cw[$c];
            if($l>$wmax){
                if($sep==-1){ if($i==$j) $i++; }
                else $i=$sep+1;
                $sep=-1; $j=$i; $l=0; $nl++;
            } else $i++;
        }
        return $nl;
    }

    function Row($data, $widths, $aligns) {
        $nb = 0;
        for($i=0;$i<count($data);$i++)
            $nb = max($nb,$this->NbLines($widths[$i],$data[$i]));
        $h = 5*$nb;
        $this->CheckPageBreak($h);
        for($i=0;$i<count($data);$i++){
            $w = $widths[$i];
            $a = isset($aligns[$i]) ? $aligns[$i] : 'L';
            $x = $this->GetX();
            $y = $this->GetY();
            $this->Rect($x,$y,$w,$h);
            $this->MultiCell($w,5,$data[$i],0,$a);
            $this->SetXY($x+$w,$y);
        }
        $this->Ln($h);
    }

    function CheckPageBreak($h) {
        if($this->GetY()+$h > $this->PageBreakTrigger)
            $this->AddPage($this->CurOrientation);
    }
}

// ==================== GENERATE PDF ====================
// $pdf = new PDF();
// $pdf->AddPage();

$pdf = new PDF('L', 'mm', 'A4'); // L = Landscape
$pdf->AddPage();

$pdf->SetFont('Arial','B',12);
$namaBulan = [
 1=>"JANUARI","FEBRUARI","MAC","APRIL","MEI","JUN",
 7=>"JULAI","OGOS","SEPTEMBER","OKTOBER","NOVEMBER","DISEMBER"
];

$pdf->Cell(0,10,"LAPORAN PENCAPAIAN PIAGAM PELANGGAN",0,1,'C');
$pdf->Cell(0,10,"BAGI BULAN ".$namaBulan[$bulan]." $tahun STRIDE",0,1,'C');
$pdf->Ln(5);

$pdf->SetFont('Arial','B',10);
$pdf->SetFillColor(200,200,200);
$header = [
    "ELEMEN PIAGAM PELANGGAN",
    "SASARAN \n %",
    "PENCAPAIAN \n %",
    "JUSTIFIKASI JIKA TIDAK DAPAT MENCAPAI SASARAN"
];
// $widths = [80,30,40,40];
$widths = [130,40,40,60];
$aligns = ['L','C','C','C'];
$pdf->Row($header,$widths,$aligns);

// ========== Row 1 ==========
$pdf->SetFont('Arial','',9);
$elemen1 = "PENYELIDIKAN PERTAHANAN DAN PERKHIDMATAN TEKNIKAL (STRIDE)\n\nPermohonan penyelidikan, penyiasatan dan kajian berkaitan teknologi pertahanan dilaksanakan dalam tempoh tiga (3) bulan daripada tarikh terima permohonan lengkap.\n\n\n";
$row = [
    $elemen1,
    "100%",
    "$achieve1% \n (Kuantiti: $capai/$total)",
    $achieve1<100 ? " " : " "
];
$pdf->Row($row,$widths,$aligns);

// ========== Row 2 (i) ==========
$elemen2i = "Menyelesaikan pengujian dan mengeluarkan laporan dalam tempoh tidak melebihi:\n\n(i) Satu (1) bulan daripada tarikh terima permohonan lengkap untuk item bukan tender perolehan;\n\n\n";
$row = [
    $elemen2i,
    "100%",
    "$achieve12% (Kuantiti: $capai12/$total12)\n[Sampel: $sampel2; Pengujian: $pengujian12]",
    $achieve12<100 ? " " : " "
];
$pdf->Row($row,$widths,$aligns);

// ========== Row 2 (ii) ==========
$elemen2ii = "Menyelesaikan pengujian dan mengeluarkan laporan dalam tempoh tidak melebihi:\n\n(ii) 45 hari daripada tarikh sampel diterima di makmal pengujian bagi item tender perolehan.\n\n\n";
$row = [
    $elemen2ii,
    "100%",
    "$achieve3% (Kuantiti: $capai3/$total3)\n[Sampel: $sampel3; Pengujian: $pengujian3]",
    $achieve3<100 ? "" : ""
];
$pdf->Row($row,$widths,$aligns);


// ========== Row 3 ==========
$elemen3 = "Pengesahan Spesifikasi Perolehan Pertahanan dilaksanakan dalam tempoh tidak melebihi 14 hari bekerja dari tarikh permohonan untuk spesifikasi yang lengkap.\n\n\n\n\n";
$row = [
    $elemen3,
    "100%",
    "$achieve4% \n (Kuantiti: $capai4/$total4 Spesifikasi)",
    $achieve4<100 ? " " : " "
];
$pdf->Row($row,$widths,$aligns);


$pdf->Output();
?>
