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
// $fasiliti_item = clean($_POST['fasiliti_item'] ?? '');
$tarikh_mula = !empty($_POST['tarikh_mula_sewaan']) ? date('Y-m-d', strtotime($_POST['tarikh_mula_sewaan'])) : null;
$tarikh_tamat = !empty($_POST['tarikh_tamat_sewaan']) ? date('Y-m-d', strtotime($_POST['tarikh_tamat_sewaan'])) : null;
$fasiliti_item = ($_POST['fasiliti_item'] === 'Lain-Lain') ? clean($_POST['lain_lain_fasiliti']) : clean($_POST['fasiliti_item']);

$encrypted_id = $encryptor->encrypt($stride_id);

if ($id && $fasiliti_item && $tarikh_mula && $tarikh_tamat) {
    $stmt = $conn->prepare("UPDATE pll_sewaan SET fasiliti_item = ?, tarikh_mula_sewaan = ?, tarikh_tamat_sewaan = ? WHERE id = ?");
    $stmt->bind_param("sssi", $fasiliti_item, $tarikh_mula, $tarikh_tamat, $id);

    if ($stmt->execute()) {
		
		logPLL($conn, $stride_id, "KEMASKINI MAKLUMAT SEWAAN - [$fasiliti_item | $tarikh_mula | $tarikh_tamat]", $_SESSION['user_id']);


        echo "...";
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Berjaya!',
                text: 'Maklumat sewaan berjaya dikemaskini.',
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = '../mohon_lain_utama.php?show=sewa&id=" . $encrypted_id . "';
            });
        </script>";
    } else {
        echo "...";
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Ralat!',
                text: 'Gagal mengemaskini maklumat.',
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
            text: 'Sila lengkapkan semua maklumat.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.history.back();
        });
    </script>";
}
?>
