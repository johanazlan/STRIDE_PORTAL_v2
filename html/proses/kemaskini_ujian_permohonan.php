<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

$conn = getDbConnection();

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Get input from POST
$rujukan_pelanggan = clean_input($_POST['rujukan_pelanggan'] ?? '');
$bahagian = clean_input($_POST['bahagian'] ?? '');
$jilid = clean_input($_POST['rujukan_jilid'] ?? '');


$tarikh_terima_surat_raw = clean_input($_POST['tarikh_terima_surat'] ?? '');
$tarikh_jangka_terima_sampel_raw = clean_input($_POST['tarikh_jangka_terima_sampel'] ?? '');
$ujian   = clean_input($_POST['ujian'] ?? '');
$sampel   = clean_input($_POST['sampel'] ?? '');
$tajuk   = clean_input($_POST['tajuk'] ?? '');
$lokasi   = clean_input($_POST['lokasi_penyimpanan'] ?? '');
$penghantar_nama     = clean_input($_POST['penghantar_nama'] ?? null);
$penghantar_emel     = filter_var(trim($_POST['penghantar_emel'] ?? ''), FILTER_SANITIZE_EMAIL); 
$penghantar_telefon     = clean_input($_POST['penghantar_telefon'] ?? null);
$penghantar_nric     = clean_input($_POST['penghantar_nric'] ?? null);


$bilangan_contoh     = clean_input($_POST['bilangan_contoh'] ?? null);
$pengenalan_contoh_ujian     = clean_input($_POST['pengenalan_contoh_ujian'] ?? null);


$stride_id        = clean_input($_POST['stride_id'] ?? '');
$encrypted_id = $encryptor->encrypt($stride_id);

if (!empty($tarikh_terima_surat_raw)) {
    $date = DateTime::createFromFormat('d-m-Y', $tarikh_terima_surat_raw);
    $tarikh_terima_surat = $date ? $date->format('Y-m-d') : null;
}

if (!empty($tarikh_jangka_terima_sampel_raw)) {
    $date = DateTime::createFromFormat('d-m-Y', $tarikh_jangka_terima_sampel_raw);
    $tarikh_jangka_terima_sampel = $date ? $date->format('Y-m-d') : null;
}


// Validate required fields
if (!$rujukan_pelanggan || !$stride_id ) {
    echo "...";
    echo "<script>
        Swal.fire({
            icon: 'warning',
            title: 'Maklumat Tidak Lengkap',
            text: 'Sila pastikan semua medan diisi.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.history.back();
        });
    </script>";
    exit;
}

// Update the applicant record
$query = "
    UPDATE permohonan_ujian SET
        rujukan_pelanggan = ?,
		tarikh_terima_surat = ?,
		tarikh_jangka_terima_sampel = ?,
		ujian = ?,
		sampel = ?,
		tajuk = ?,
		lokasi_penyimpanan = ?,
		penghantar_nama = ?, 
		penghantar_nric = ?,
		penghantar_emel = ?, 
		penghantar_telefon = ?, 
		bilangan_contoh = ?, 
		pengenalan_contoh_ujian = ?,
		ownership = ?,
		jilid = ?
    WHERE stride_id = ?
";



$stmt = $conn->prepare($query);
$stmt->bind_param("ssssssssssssssss", $rujukan_pelanggan, $tarikh_terima_surat, $tarikh_jangka_terima_sampel,
$ujian, $sampel, $tajuk, $lokasi, $penghantar_nama,$penghantar_nric,  $penghantar_emel, $penghantar_telefon, $bilangan_contoh, 
$pengenalan_contoh_ujian, $bahagian, $jilid, $stride_id);

if ($stmt->execute()) {
	
	logPLL($conn, $stride_id, "KEMASKINI MAKLUMAT PERMOHONAN - [$rujukan_pelanggan, $tarikh_terima_surat, $tarikh_jangka_terima_sampel,$ujian, $sampel, $tajuk, $lokasi, $penghantar_nama, $penghantar_emel, $penghantar_telefon, $bilangan_contoh, $pengenalan_contoh_ujian, $bahagian, $jilid]", $_SESSION['user_id']);
	
    echo "...";
    echo "<script>
        Swal.fire({
            icon: 'success',
            title: 'Kemaskini Berjaya',
            text: 'Maklumat permohonan telah dikemaskini.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.location.href = '../tugasan_utama.php?id=$encrypted_id';
        });
    </script>";
} else { 
    echo "...";
    echo "<script>
        Swal.fire({
            icon: 'error',
            title: 'Ralat Kemaskini',
            text: 'Gagal mengemaskini maklumat pelanggan.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.history.back();
        });
    </script>";
}

$stmt->close();
?>
