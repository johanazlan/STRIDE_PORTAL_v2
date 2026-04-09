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

function clean_input2($data) {
    return trim($data);
}

$conn = getDbConnection();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ;
    $semakan_pegawai = clean_input2($_POST['semakan_pegawai'] ?? '');
    $semakan_jika_lain = clean_input($_POST['semakan_jika_lain'] ?? '');
    $jangkaan_mula = !empty($_POST['jangkaan_mula']) ? date('Y-m-d', strtotime($_POST['jangkaan_mula'])) : null;
    $jangkaan_siap = !empty($_POST['jangkaan_siap']) ? date('Y-m-d', strtotime($_POST['jangkaan_siap'])) : null;
    $tarikh_mula = !empty($_POST['tarikh_mula']) ? date('Y-m-d', strtotime($_POST['tarikh_mula'])) : null;
    $tarikh_siap = !empty($_POST['tarikh_siap']) ? date('Y-m-d', strtotime($_POST['tarikh_siap'])) : null;
    $ulasan_lewat = clean_input($_POST['ulasan_lewat'] ?? '');
    $semakan_keperluan = $_POST['semakan_keperluan'] ?? [];
    $keperluan_jika_lain = clean_input($_POST['keperluan_jika_lain'] ?? '');
	$status = $_POST['status'] ?? '';
	$keterangan_pembatalan = $_POST['keterangan_pembatalan'] ?? '';
	// $nilai = isset($_POST['nilai']) ? number_format((float)$_POST['nilai'], 2, '.', '') : null;
	
	
	$stride_id        = clean_input($_POST['stride_id'] ?? '');
	$encrypted_id = $encryptor->encrypt($stride_id);

    // Start transaction
    $conn->begin_transaction();

    try {
		
		if($status != 'Permohonan Dibatalkan') { $keterangan_pembatalan = ''; }
		
        // Update main table
        $stmt = $conn->prepare("UPDATE pll_perincian_fabrikasi 
            SET semakan_pegawai = ?, semakan_jika_lain = ?, jangkaan_mula = ?, jangkaan_siap = ?, tarikh_mula = ?, tarikh_siap = ?, ulasan_lewat = ? ,
			status = ?, keterangan_pembatalan  = ?
            WHERE id = ?");
        $stmt->bind_param("sssssssssi", $semakan_pegawai, $semakan_jika_lain, $jangkaan_mula, $jangkaan_siap, $tarikh_mula, $tarikh_siap, $ulasan_lewat, $status, $keterangan_pembatalan,  $id);
        $stmt->execute();
        $stmt->close();

        // Clear previous keperluan records
        $conn->query("DELETE FROM pll_keperluan_fabrikasi WHERE fabrikasi_id = $id");
		
		$dummy = "Dummy";
		$stmt = $conn->prepare("INSERT INTO pll_keperluan_fabrikasi (fabrikasi_id, keperluan) VALUES (?, ?)");
                $stmt->bind_param("is", $id, $dummy);
                $stmt->execute();
                $stmt->close();
				
				//if status tukar SELESAI, update main table permohonan lain2 di bawah ini
				if($status == 'Selesai') {
					$status_terkini = 'SELESAI';
					 $stmt = $conn->prepare("UPDATE permohonan_lain_lain SET status = ?	WHERE stride_id = ?");
					$stmt->bind_param("ss", $status_terkini, $stride_id);
					$stmt->execute();
					$stmt->close();
				}
				//if status tukar SELESAI, update main table permohonan lain2 di atas ini
				
				
        // Re-insert keperluan
        foreach ($semakan_keperluan as $item) {
            if ($item === 'Others' && !empty($keperluan_jika_lain)) {
                $stmt = $conn->prepare("INSERT INTO pll_keperluan_fabrikasi (fabrikasi_id, keperluan, keperluan_lain) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $id, $item, $keperluan_jika_lain);
                $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $conn->prepare("INSERT INTO pll_keperluan_fabrikasi (fabrikasi_id, keperluan) VALUES (?, ?)");
                $stmt->bind_param("is", $id, $item);
                $stmt->execute();
                $stmt->close();
            }
        }

        // Commit transaction
        $conn->commit();

        $result2 = 'Berjaya';
        $message2 = 'Rekod berjaya dikemaskini.';
    } catch (Exception $e) {
        $conn->rollback();
        $result2 = 'Ralat';
        $message2 = 'Ralat semasa mengemaskini data: ' . $e->getMessage();
    }

logPLL($conn, $stride_id, "KEMASKINI MAKLUMAT PERINCIAN - [$semakan_pegawai | $semakan_jika_lain | $jangkaan_mula | $jangkaan_siap | $tarikh_mula | $tarikh_siap | $ulasan_lewat | $id]", $_SESSION['user_id']);
		//| $nilai 
    // Redirect with SweetAlert
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
	echo "...";
    // echo "<script>
        // Swal.fire({
            // title: '$result',
            // text: '$message',
            // icon: '$result',
            // confirmButtonText: 'Kembali'
        // }).then(() => {
            // window.location.href = '../mohon_lain_utama.php?show=perincianfabrikasi&id=$encrypted_id'; 
        // });
    // </script>";
	
	echo "<script>
            Swal.fire({
              icon: 'info',
              title: 'Rekod Dikemaskini',
              text: 'Rekod berjaya dikemaskini.',
              confirmButtonText: 'OK'
            }).then(() => {
              window.location.href = '../mohon_lain_utama.php?show=perincianfabrikasi&id=$encrypted_id'; 
            });
        </script>";

		
} else {
    header("Location: ../dashboard.php");
    exit;
}
