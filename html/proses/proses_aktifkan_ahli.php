<?php
session_start();
require_once '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/email.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);
$conn = getDbConnection();

if (isset($_POST['id'])) {
    $ahli_id = $encryptor->decrypt($_POST['userid']);
	$stride_id = $encryptor->decrypt($_POST['id']);

	$encrypted_id = $encryptor->encrypt($stride_id); 
	
    // Get the ahli/user details from users table
    $stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->bind_param("s", $ahli_id);
    $stmt->execute();
    $result = $stmt->get_result();



    if ($user = $result->fetch_assoc()) {
        $nama_ahli = $user['name'];
        $emel_ahli = $user['email'];
		
		// exit("test - $ahli_id - $stride_id");

        // Update status (if required) 
        $update = $conn->prepare("UPDATE pll_ahli SET status = 'Active' WHERE stride_id = ? and ahli_nama = ? AND status = 'Pending'");
        $update->bind_param("ss", $stride_id, $ahli_id);
        $update->execute();
		
					
					$stmt3 = $conn->prepare("SELECT ahli_peranan FROM pll_ahli WHERE stride_id = ? and ahli_nama = ?");
					$stmt3->bind_param("ss", $stride_id, $ahli_id);
					$stmt3->execute();
					$result3 = $stmt3->get_result();
					if ($peranan = $result3->fetch_assoc()) {  $peranan_ahli = $peranan['ahli_peranan'];  }


 $stmt = $conn->prepare("SELECT b.nama as 'aktiviti' 
 FROM permohonan_lain_lain as a, lookup_jenis_perkhidmatan_lain as b 
 WHERE a.application_id = b.id
 AND a.stride_id = ?");
    $stmt->bind_param("s",$stride_id);
    $stmt->execute();
    $result2 = $stmt->get_result();



    if ($kategori = $result2->fetch_assoc()) {
	$aktiviti = $kategori['aktiviti']; }
		
		
 


        // Prepare email
        // $subject = "Akaun Anda Telah Diluluskan";
        // $body = "
        // <p>Assalamualaikum dan Salam Sejahtera,</p>
        // <p><strong>$nama_ahli</strong></p>
        // <p>Akaun anda telah diluluskan. Anda kini boleh mengakses sistem sebagai ahli yang sah.</p>
        // <br>
        // <p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
        // ";

// $subject = '[eSMMB]Pendaftaran Ahli STRIDE';
		// $body = "
	// <p>Assalamualaikum dan Salam Sejahtera,</p>
    // <p><strong>$nama_keahlian</strong></p>
    // <p>Anda telah didaftarkan sebagai ahli di bawah rekod <strong>$project</strong>.</p>
    // <p>Jika terdapat sebarang pertanyaan, sila hubungi Bahagian yang terlibat.</p>
    // <br>
   // <p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
	// ";
	if($peranan_ahli  == 'Ketua Tim') {
	$subject = '[eSMMB]Pendaftaran Ketua Tim STRIDE';
	} else {
	$subject = '[eSMMB]Pendaftaran Ahli STRIDE';	
	}
	
	if($peranan_ahli  == 'Ketua Tim') {
	$body = "
	<p>Assalamualaikum dan Salam Sejahtera,</p>
    <p><strong>$nama_keahlian</strong></p>
    <p>Anda telah didaftarkan sebagai Ketua Tim di bawah rekod <strong>$aktiviti ($stride_id)</strong>.</p>
    <p>Jika terdapat sebarang pertanyaan, sila hubungi Bahagian yang terlibat.</p>
    <br>
   <p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
	";
	} else {
	$body = "
	<p>Assalamualaikum dan Salam Sejahtera,</p>
    <p><strong>$nama_keahlian</strong></p>
    <p>Anda telah didaftarkan sebagai ahli di bawah rekod <strong>$aktiviti ($stride_id)</strong>.</p>
    <p>Jika terdapat sebarang pertanyaan, sila hubungi Bahagian yang terlibat.</p>
    <br>
   <p>Sekian, terima kasih.<br>Sistem eSMMB STRIDE</p>
	";	
	}
	
	
        send_email($emel_ahli, $subject, $body, 'Akaun Diluluskan');

        // Show success alert and redirect (with SweetAlert or plain)
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
		 echo "...";
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Berjaya!',
                text: 'Ahli telah diluluskan untuk permohonan tersebut dan email telah dihantar.' ,
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = '../mohon_lain_utama.php?show=keahlian&id={$encrypted_id}';
            });
        </script>";
        exit;
    }
}

// Fallback: redirect if no ID or error
header("Location: ../mohon_lain_utama.php?show=keahlian&id={$encrypted_id}");
exit;
?>
 