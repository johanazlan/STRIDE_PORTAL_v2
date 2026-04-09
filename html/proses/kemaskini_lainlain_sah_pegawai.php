<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

$conn = getDbConnection();

$stride_id = clean_input($_POST['stride_id'] ?? '');
$pegawai = $_SESSION['user_name'];
$tarikh_sah = date('Y-m-d');

$query = "UPDATE pll_perincian_fabrikasi 
          SET pengesahan_pegawai = ?, tarikh_pengesahan_pegawai = ?
          WHERE stride_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("sss", $pegawai, $tarikh_sah, $stride_id);

if ($stmt->execute()) {
    $encrypted_id = $encryptor->encrypt($stride_id);
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
	echo "...";
    echo    "<script>
            Swal.fire({
                icon: 'success',
                title: 'Berjaya',
                text: 'Pengesahan berjaya dikemaskini',
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = '../mohon_lain_utama.php?show=sahfabrikasi&id=$encrypted_id';
            });
        </script>";
} else {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
	echo "...";
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Ralat',
                text: 'Pengesahan gagal dikemaskini!',
                confirmButtonText: 'OK'
            }).then(() => {
                window.history.back();
            });
        </script>";
}
?>
 