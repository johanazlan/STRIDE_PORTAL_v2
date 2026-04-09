<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';
require_once '../functions/email.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);
$conn = getDbConnection();

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

$id_encrypted = $_POST['userid'] ?? '';
$stride_id    = $_POST['stride_id'] ?? '';
$name    = $_POST['name'] ?? '';
$email   = $_POST['email'] ?? '';
$project    = $_POST['project'] ?? '';

$id = $encryptor->decrypt($id_encrypted);
$stride_id = $encryptor->decrypt($stride_id);

if ($id) {
    $stmt = $conn->prepare("UPDATE pll_ahli SET status = 'Inactive' WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $encrypted_stride = $encryptor->encrypt($stride_id);
		
		logPLL($conn, $stride_id, "BATALKAN AHLI - [$id]", $_SESSION['user_id']);
	
	$subject = '[eSMMB]Pembatalan Ahli STRIDE';
		$body = "
	<p>Assalamualaikum dan Salam Sejahtera,</p>
    <p><strong>$name</strong></p>
    <p>Keahlian anda di bawah rekod <strong>$project</strong> telah dibatalkan.</p>
    <p>Jika terdapat sebarang pertanyaan, sila hubungi Bahagian yang terlibat.</p>
    <br>
   <p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
	";

			send_email($email, $subject, $body, 'Pendaftaran Ahli');
	
        echo "...";
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Berjaya!',
                text: 'Status ahli telah dikemaskini. Bekas ahli akan dimaklumkan melalui emel.',
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = '../mohon_lain_utama.php?show=keahlian&id={$encrypted_stride}';
            });
        </script>";
    } else {
        echo "...";
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Ralat!',
                text: 'Gagal mengemaskini status ahli.',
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
            icon: 'error',
            title: 'Input Tidak Sah!',
            confirmButtonText: 'OK'
        }).then(() => {
            window.history.back();
        });
    </script>";
}
?>
