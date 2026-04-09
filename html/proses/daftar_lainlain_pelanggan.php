<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../functions/functions.php';

$user_id = $_SESSION['user_id']; 
$bahagian = $_SESSION['user_bahagian'];
$unit = $_SESSION['user_unit'];
$conn = getDbConnection();

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function generateRandomString($length = 5) {
    return substr(bin2hex(random_bytes($length)), 0, $length);
}



$kod_permohonan = clean_input($_POST['kod_permohonan'] ?? '');
$kod_stride     = clean_input($_POST['kod_stride'] ?? '');
$name           = clean_input($_POST['name'] ?? '');
$nric           = clean_input($_POST['nric'] ?? '');
$jawatan        = clean_input($_POST['jawatan'] ?? '');
$telephone      = clean_input($_POST['telephone'] ?? '');
$telephone_office  = clean_input($_POST['telephone_office'] ?? '');
$email          = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$address        = clean_input($_POST['address'] ?? '');
$company_name   = clean_input($_POST['company_name'] ?? '');
$applicant_type = clean_input($_POST['applicant_type'] ?? ''); 
$tajuk_permohonan = clean_input($_POST['tajuk_permohonan'] ?? '');
$kategori_pemohon = clean_input($_POST['kategori_pemohon'] ?? '');
$bahagian_id = isset($_POST['bahagian_id']) && is_numeric($_POST['bahagian_id']) ? (int) $_POST['bahagian_id'] : null;
$unit_id     = isset($_POST['unit_id']) && is_numeric($_POST['unit_id']) ? (int) $_POST['unit_id'] : null;
$status_bayaran = clean_input($_POST['status_bayaran'] ?? 'PERCUMA');
$tat_days = (int)($_POST['tat_days'] ?? 0);

// Add business days starting from tomorrow, skipping Sat/Sun.
// Optionally pass public holidays (Y-m-d) to skip them too.
function addBusinessDays(string $tz, int $days, array $holidays = []): DateTime {
    $d = new DateTime('today', new DateTimeZone($tz)); 

    $added = 0;
    while ($added < $days) {
        $d->modify('+1 day');                 // exclude "today", start counting from next day
        $dow = (int)$d->format('N');          // 1=Mon ... 6=Sat, 7=Sun
        $ymd = $d->format('Y-m-d');

        if ($dow >= 6) continue;              // skip Sat/Sun
        if (in_array($ymd, $holidays, true)) continue; // skip holidays if provided
        $added++;
    }
    return $d;
}

// Example usage:
$tz = 'Asia/Kuala_Lumpur';
$holidays = []; // e.g. ['2025-08-31']; // optional

$dueDate = addBusinessDays($tz, $tat_days, $holidays);
$dateline = $dueDate->format('Y-m-d');

// Ambil tahun dari field tarikh_terima_surat yang user isi
$year_full = date('Y'); // contoh: 2025
$year_short = date('y'); // contoh: 25

// Kira jumlah rekod dalam tahun yang sama
$query = "SELECT COUNT(*) as total 
          FROM  permohonan_lain_lain , lookup_jenis_perkhidmatan_lain, pll_permohonan 
          WHERE permohonan_lain_lain.stride_id = pll_permohonan.stride_id
          AND permohonan_lain_lain.application_id = lookup_jenis_perkhidmatan_lain.id
          AND lookup_jenis_perkhidmatan_lain. kod = ?
          AND YEAR(pll_permohonan.tarikh_terima_surat) = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("si", $kod_stride, $year_full);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$current_total = (int)$row['total'];

// Tambah 1 untuk nombor seterusnya
$next_number = str_pad($current_total + 1, 5, '0', STR_PAD_LEFT);

// Bentuk stride_id = Y/00001
$stride_id = $year_short . "/$kod_stride/" . $next_number;

// $unique_id = generateRandomString(); 
// $this_year = date('Y');
// $stride_id = "STRIDE/$kod_stride/$this_year/$unique_id";
$date_created = date('Y-m-d H:i:s');

function redirectWithSweetAlert($type, $title, $message, $redirect) {
	echo "..";
    echo "
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <script>
        Swal.fire({
            icon: '$type',
            title: '$title',
            text: '$message',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK'
        }).then(() => {
            window.location.href = '$redirect';
        });
    </script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kod_permohonan && $kod_stride) {
    // Semak jika pemohon wujud
    $query = "SELECT id FROM applicants WHERE name = ? AND email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $name, $email);
    $stmt->execute();
    $stmt->store_result();

    $applicant_id = null;
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($applicant_id);
        $stmt->fetch();
    }
    $stmt->close();

    if ($applicant_id) {
        // KEMASKINI
        $query = "UPDATE applicants SET category_id = ?, stride_bahagian = ?, stride_unit = ?,  name = ?, company_name = ?, telephone = ?, address = ?, 
		email = ?, designation = ?, date_updated = NOW(), telephone_office = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssssssssi", $applicant_type, $bahagian_id, $unit_id, $name, $company_name, $telephone, $address, $email, $jawatan, $telephone_office, $applicant_id);

        if (!$stmt->execute()) {
            redirectWithSweetAlert('error', 'Gagal!', 'Gagal Mengemaskini Rekod Pelanggan.', '../pengurusan_permohonan_lain2.php');
        }
        $stmt->close(); 
    } else {
        // TAMBAH BARU
        $query = "INSERT INTO applicants (telephone_office, stride_bahagian, stride_unit, category_id, name, nric, designation, company_name, email, telephone, address, date_created) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssssssss", $telephone_office, $bahagian_id, $unit_id, $applicant_type, $name, $nric, $jawatan, $company_name, $email, $telephone, $address);
 
        if ($stmt->execute()) {
            $applicant_id = $stmt->insert_id;
        } else {
            redirectWithSweetAlert('error', 'Gagal!', 'Gagal Mendaftar Rekod Pelanggan.', '../pengurusan_permohonan_lain2.php');
        }
        $stmt->close();
    }

    if (!$applicant_id) {
        redirectWithSweetAlert('error', 'Ralat', 'ID Pelanggan Tidak Sah.', '../pengurusan_permohonan_lain2.php');
    }
	
	// ✅ Masukkan ke dalam jadual permohonan_lain_lain dan lain-lain table
		$query = "INSERT INTO permohonan_lain_lain (
			stride_id, application_id, applicant_id, ownership, ownership_unit, tajuk,
			submitted_by, submitted_bahagian, submitted_unit, date_created, kategori_pemohon, status_bayaran
		) VALUES (?, ?, ?, ?,?, ?, ?, ?, ?, NOW(), ?, ?)";

		$stmt = $conn->prepare($query);
		$stmt->bind_param("ssiiississs", $stride_id, $kod_permohonan, $applicant_id, $bahagian,$unit, $tajuk_permohonan, $user_id, $bahagian, $unit, $kategori_pemohon, $status_bayaran);

		if (!$stmt->execute()) {
			redirectWithSweetAlert('error', 'Ralat', 'Gagal menyimpan permohonan ke dalam pangkalan data.', '../pengurusan_permohonan_lain2.php');
		}
		
		
		
		$query = "INSERT INTO pll_permohonan (stride_id, info_tajuk, tarikh_tat) VALUES (?, ?, ?)";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("sss", $stride_id, $tajuk_permohonan, $dateline);

		if (!$stmt->execute()) {
			redirectWithSweetAlert('error', 'Ralat', 'Gagal menyimpan permohonan ke dalam pangkalan data.', '../pengurusan_permohonan_lain2.php');
		}
		
		
		$query = "INSERT INTO pll_perincian_teknikal (stride_id) VALUES (?)";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("s", $stride_id);

		if (!$stmt->execute()) {
			redirectWithSweetAlert('error', 'Ralat', 'Gagal menyimpan permohonan ke dalam pangkalan data.', '../pengurusan_permohonan_lain2.php');
		}
		
		$query = "INSERT INTO pll_penghantar (stride_id) VALUES (?)";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("s", $stride_id);

		if (!$stmt->execute()) {
			redirectWithSweetAlert('error', 'Ralat', 'Gagal menyimpan permohonan ke dalam pangkalan data.', '../pengurusan_permohonan_lain2.php');
		}
		
		if($kod_permohonan == '7') {
		$query = "INSERT INTO pll_sewaan (stride_id) VALUES (?)";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("s", $stride_id);

		if (!$stmt->execute()) {
			redirectWithSweetAlert('error', 'Ralat', 'Gagal menyimpan permohonan ke dalam pangkalan data.', '../pengurusan_permohonan_lain2.php');
		}
		}
		
		if($kod_permohonan == '6') {
		$query = "INSERT INTO pll_perincian_fabrikasi (stride_id) VALUES (?)";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("s", $stride_id);

		if (!$stmt->execute()) {
			redirectWithSweetAlert('error', 'Ralat', 'Gagal menyimpan permohonan ke dalam pangkalan data.', '../pengurusan_permohonan_lain2.php');
		}
		}
		
		
		
 
		$stmt->close();

	logPLL($conn, $stride_id, "DAFTAR REKOD BARU - [$stride_id | $kod_permohonan | $applicant_id | $bahagian | $unit | $tajuk_permohonan | $user_id | $bahagian | $unit]", $_SESSION['user_id']);

    // BERJAYA
    redirectWithSweetAlert('success', 'Berjaya!', 'Pendaftaran Pelanggan Berjaya.', '../pengurusan_permohonan_lain2.php');

} else {
    redirectWithSweetAlert('error', 'Ralat', 'Data tidak lengkap atau tidak sah.', '../pengurusan_permohonan_lain2.php');
}
?>
