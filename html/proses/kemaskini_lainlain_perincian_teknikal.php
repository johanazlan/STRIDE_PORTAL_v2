<?php
session_start();
include '../include/protected.php';
require_once '../config/db.php'; // sambungan ke DB
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

$today = date('Y-m-d');

$conn = getDbConnection();

function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Semak jika POST dan ada ID
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {

	$id = clean($_POST['id'] ?? '');
	$stride_id = clean($_POST['stride_id'] ?? '');
	$encrypted_id = $encryptor->encrypt($stride_id);


    // Terima & bersihkan input
    $tarikh_mula = !empty($_POST['tarikh_mula_kerja']) ? date('Y-m-d', strtotime(clean($_POST['tarikh_mula_kerja']))) : null;
    $tarikh_siap = !empty($_POST['tarikh_siap_kerja']) ? date('Y-m-d', strtotime(clean($_POST['tarikh_siap_kerja']))) : null;
    $nombor_laporan = clean($_POST['nombor_laporan']);
    $maklumat = clean($_POST['maklumat']);
    $status = clean($_POST['status']);
    $keterangan_pembatalan = isset($_POST['keterangan_pembatalan']) ? clean($_POST['keterangan_pembatalan']) : '';
	
	if($status != 'Permohonan Dibatalkan') { $keterangan_pembatalan = ''; }

    // SQL kemaskini
    $stmt = $conn->prepare("UPDATE pll_perincian_teknikal 
        SET tarikh_mula_kerja = ?, tarikh_siap_kerja = ?, nombor_laporan = ?, maklumat = ?, status = ?, keterangan_pembatalan = ?
        WHERE id = ?");
    $stmt->bind_param("ssssssi", $tarikh_mula, $tarikh_siap, $nombor_laporan, $maklumat, $status, $keterangan_pembatalan, $id);

    if ($stmt->execute()) {
		
		//if status tukar SELESAI, update main table permohonan lain2 di bawah ini
				if($status == 'Selesai') {
					$status_terkini = 'SELESAI';
					 $stmt = $conn->prepare("UPDATE permohonan_lain_lain SET status = ?	WHERE stride_id = ?");
					$stmt->bind_param("ss", $status_terkini, $stride_id);
					$stmt->execute();
					
				}
				
				if($status == 'Permohonan Dibatalkan') {
					$status_terkini = 'DIBATALKAN';
					 $stmt = $conn->prepare("UPDATE permohonan_lain_lain SET status = ?	WHERE stride_id = ?");
					$stmt->bind_param("ss", $status_terkini, $stride_id);
					$stmt->execute();
					
				}
				//if status tukar SELESAI, update main table permohonan lain2 di atas ini
				
		
		logPLL($conn, $stride_id, "KEMASKINI PERINCIAN TEKNIKAL - [$tarikh_mula | $tarikh_siap | $nombor_laporan | $maklumat | $status | $keterangan_pembatalan | $id]", $_SESSION['user_id']);
		
        $msg = "Maklumat perincian telah dikemaskini.";
        $success = true;
    } else {
        $msg = "Maklumat perincian gagal dikemaskini.";
        $success = false;
    }

    $stmt->close();
} else {
    $msg = "Permintaan tidak sah.";
    $success = false;
}
?>

<!-- Papar notifikasi dan redirect -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
...
<script>
    Swal.fire({
        icon: '<?= $success ? 'success' : 'error' ?>',
        title: '<?= $success ? 'Berjaya' : 'Ralat' ?>',
        text: '<?= $msg ?>',
        confirmButtonText: 'OK'
    }).then(() => {
        window.location.href = '../mohon_lain_utama.php?show=perincian&id=<?= $encrypted_id ?>';
    });
</script>
