<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

$conn = getDbConnection();
echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

$id = clean($_POST['id'] ?? '');
$stride_id = clean($_POST['stride_id'] ?? '');
$nama_penghantar = clean($_POST['nama_penghantar'] ?? '');
$nric_penghantar = clean($_POST['nric_penghantar'] ?? '');
$jawatan_penghantar = clean($_POST['jawatan_penghantar'] ?? '');

$encrypted_id = $encryptor->encrypt($stride_id);

if ($id && $nama_penghantar) {
    $stmt = $conn->prepare("UPDATE pll_penghantar SET 
        nama_penghantar = ?, 
        nric_penghantar = ?, 
        jawatan_penghantar = ? 
        WHERE id = ?");

    $stmt->bind_param("sssi", $nama_penghantar, $nric_penghantar, $jawatan_penghantar, $id);

    if ($stmt->execute()) {
		
		logPLL($conn, $stride_id, "KEMASKINI MAKLUMAT PENGHANTAR - [$nama_penghantar | $nric_penghantar | $jawatan_penghantar]", $_SESSION['user_id']);


        echo "...";
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Berjaya!',
                text: 'Maklumat penghantar berjaya dikemaskini.',
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = '../mohon_lain_utama.php?show=hantar&id=$encrypted_id';
            });
        </script>";
    } else {
        echo "...";
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Ralat!',
                text: 'Kemaskini gagal. Sila cuba lagi.',
                confirmButtonText: 'OK'
            }).then(() => {
                window.history.back();
            });
        </script>";
    }
    $stmt->close();
} else {
    echo "...";
    echo "<script>
        Swal.fire({
            icon: 'warning',
            title: 'Data Tidak Lengkap',
            text: 'Nama Penghantar diperlukan.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.history.back();
        });
    </script>";
}
?>
