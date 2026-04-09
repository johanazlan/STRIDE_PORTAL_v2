<?php
session_start();
include '../include/protected.php'; 
require '../config/db.php';
require_once '../functions/functions.php';
require_once '../config/config.php';       // Loads ENCRYPTION_KEY
require_once '../classes/encryptor.php';     // Loads Encryptor class
require_once '../functions/email.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);


$user_id   = $_SESSION['user_id'];
$bahagian  = $_SESSION['user_bahagian'];
$unit      = $_SESSION['user_unit'];
$conn      = getDbConnection();

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stride_id     = clean_input($_POST['stride_id'] ?? '');
    $ahli_nama     = clean_input($_POST['pegawai'] ?? '');
    $ahli_peranan  = clean_input($_POST['jawatan'] ?? '');
    $ahli_bahagian = clean_input($_POST['bahagian'] ?? '');
	$unit_keahlian = clean_input($_POST['unit'] ?? '');
	$project = clean_input($_POST['project'] ?? '');
	$nama_keahlian = clean_input($_POST['nama_keahlian'] ?? '');
	
	
    $ahli_emel     = filter_var($_POST['emel'] ?? '', FILTER_SANITIZE_EMAIL);

    if ($stride_id && $ahli_nama && $ahli_peranan && $ahli_bahagian && $ahli_emel) {
		
		$statusaktif = 'Active';
		
		// Check if the member already exists for this stride_id
		$check_stmt = $conn->prepare("SELECT id FROM pll_ahli WHERE stride_id = ? AND ahli_nama = ? and status = ?");
		$check_stmt->bind_param("sss", $stride_id, $ahli_nama, $statusaktif);
		$check_stmt->execute();
		$check_stmt->store_result();

		if ($check_stmt->num_rows > 0) {
			echo "...";
			echo "<script>
				Swal.fire({
					icon: 'warning',
					title: 'Maklumat Telah Wujud',
					text: 'Ahli ini telah pun didaftarkan untuk STRIDE ID ini.',
					confirmButtonText: 'OK'
				}).then(() => {
					window.location.href = '../mohon_lain_utama.php?show=keahlian&id={$encryptor->encrypt($stride_id)}';
				});
			</script>";
			$check_stmt->close();
			exit;
		}
		$check_stmt->close();


        $stmt = $conn->prepare("INSERT INTO pll_ahli (stride_id, ahli_nama, ahli_peranan, ahli_bahagian, ahli_emel, ahli_unit) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $stride_id, $ahli_nama, $ahli_peranan, $ahli_bahagian, $ahli_emel, $unit_keahlian);
		
		$encrypted_id = $encryptor->encrypt($stride_id); 
		
		
        if ($stmt->execute()) {
			
			logPLL($conn, $stride_id, "DAFTAR AHLI BARU - [$ahli_nama | $ahli_peranan | $ahli_bahagian | $unit_keahlian |  $ahli_emel]", $_SESSION['user_id']);
			
			$subject = '[eSMMB]Pendaftaran Ahli STRIDE';
		$body = "
	<p>Assalamualaikum dan Salam Sejahtera,</p>
    <p><strong>$nama_keahlian</strong></p>
    <p>Anda telah didaftarkan sebagai ahli di bawah rekod <strong>$project</strong>.</p>
    <p>Jika terdapat sebarang pertanyaan, sila hubungi Bahagian yang terlibat.</p>
    <br>
   <p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
	";
 
		//comment 13hbNov2025	send_email($ahli_emel, $subject, $body, 'Pendaftaran Ahli');
	   
            echo "...";
            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Berjaya!',
                    text: 'Ahli telah berjaya didaftarkan.',
                    confirmButtonText: 'OK'
                }).then(() => {
                    window.location.href = '../mohon_lain_utama.php?show=keahlian&id={$encrypted_id}';
                });
            </script>";
        } else {
            echo "...";
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Ralat!',
                    text: 'Gagal menyimpan maklumat ahli.',
                    confirmButtonText: 'Cuba Lagi'
                }).then(() => {
                    window.location.href = '../mohon_lain_utama.php?show=keahlian&id={$encrypted_id}';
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
                text: 'Sila isi semua medan diperlukan.',
                confirmButtonText: 'OK'
            }).then(() => {
                window.history.back();
            });
        </script>";
    }
}
?>
