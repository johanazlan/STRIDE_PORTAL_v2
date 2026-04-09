<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

$conn = getDbConnection();
$user_id = $_SESSION['user_id'];

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$id_encrypted = $_POST['lampiran_id'] ?? '';
	$lampiran_id = $encryptor->decrypt($id_encrypted);
    $stride_id = $_POST['stride_id'] ?? '';

    if ($lampiran_id > 0 ) {
        $stmt = $conn->prepare("UPDATE pll_lampiran SET status = 'Inactive' WHERE id = ?");
        $stmt->bind_param("i", $lampiran_id );
        
        if ($stmt->execute()) {
            $encrypted_id = $encryptor->encrypt($stride_id);
			
			logPLL($conn, $stride_id, "HAPUS LAMPIRAN - [$lampiran_id]", $_SESSION['user_id']);
			
            echo "...";
            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Berjaya!',
                    text: 'Lampiran berjaya dipadam.',
                    confirmButtonText: 'OK'
                }).then(() => {
                    window.location.href = '../mohon_lain_utama.php?show=lampiran&id={$encrypted_id}';
                });
            </script>";
        } else {
            echo "...";
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Ralat!',
                    text: 'Gagal memadam lampiran.',
                    confirmButtonText: 'Cuba Lagi'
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
                title: 'Ralat Input!',
                text: 'Maklumat tidak lengkap.',
                confirmButtonText: 'OK'
            }).then(() => {
                window.history.back();
            });
        </script>";
    }
} else {
    header('Location: ../dashboard.php');
    exit;
}
