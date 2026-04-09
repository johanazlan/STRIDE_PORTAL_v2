<?php
session_start();
include '../include/protected.php';
require_once '../config/db.php';
require_once '../functions/functions.php';
require_once '../config/config.php';       // Loads ENCRYPTION_KEY
require_once '../classes/encryptor.php';     // Loads Encryptor class

$encryptor = new Encryptor(ENCRYPTION_KEY);

$conn = getDbConnection();

$id = $_POST['id'] ?? '';
$portal_id = $_POST['portal_id'] ?? '';
$action_status = $_POST['action_status'] ?? '';
$catatan = $_POST['catatan'] ?? '';

$user_id   = $_SESSION['user_id'];
$bahagian  = $_SESSION['user_bahagian'];
$unit      = $_SESSION['user_unit'];

$encrypted_id = $encryptor->encrypt($portal_id); 

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

if ($id && $action_status) {
    // Update permohonan_sebutharga
    // $stmt = $conn->prepare("UPDATE permohonan_sebutharga SET action_status = ?, action_catatan = ? WHERE id = ?");
    // $stmt->bind_param("ssi", $action_status, $catatan, $id);
	
	if($action_status == 'Pengarah') {
	$stmt = $conn->prepare("UPDATE  senarai_sebut_harga  SET check_by = ?, check_at = NOW(),
	action_status = ?, action_catatan = ? WHERE portal_id = ? and id = ?");
    $stmt->bind_param("sssss", $user_id, $action_status, $catatan, $portal_id,$id );
	}
	
	if($action_status == 'BPSPT') {
	$stmt = $conn->prepare("UPDATE  senarai_sebut_harga  SET supported_by = ?, supported_at = NOW(),
	action_status = ?, action_catatan = ? WHERE portal_id = ? and id = ?");
    $stmt->bind_param("sssss", $user_id, $action_status, $catatan, $portal_id,$id );
	}
	
	if($action_status == 'Selesai') {
		
	$expired_date = date('Y-m-d', strtotime('+30 days'));
	
	$stmt = $conn->prepare("UPDATE  senarai_sebut_harga  SET 
	quotation_expired_date = ?, approved_by = ?, approved_at = NOW(),
	action_status = ?, action_catatan = ? WHERE portal_id = ? and id = ?");
    $stmt->bind_param("ssssss", $expired_date, $user_id, $action_status, $catatan, $portal_id,$id );
	}
	
	if($action_status == 'Revised') {
	$stmt = $conn->prepare("UPDATE  senarai_sebut_harga  SET revised_by = ?, revised_at = NOW(),
	action_status = ?, action_catatan = ? WHERE portal_id = ? and id = ?");
    $stmt->bind_param("sssss", $user_id, $action_status, $catatan,   $portal_id,$id );
	}
	
	
    if ($stmt->execute()) {
		
		logPLL($conn, $portal_id, "Tindakan Sebut Harga - [$id | $portal_id | $action_status | $catatan]", $_SESSION['user_id']);

        // echo "<script>alert('Status berjaya dikemaskini!');window.history.back();</script>";
		
		echo "...";
            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Berjaya!',
                    text: 'Status berjaya dikemaskini!',
                    confirmButtonText: 'OK'
                }).then(() => {
                    window.location.href = '../pengurusan_sebutharga_bspt.php';
                });
            </script>";
			
			
    } else {
		
		echo "...";
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Ralat!',
                    text: 'Gagal dikemaskini.',
                    confirmButtonText: 'Cuba Lagi'
                }).then(() => {
                    window.location.href = '../pengurusan_sebutharga_bspt.php';
                });
            </script>";
			
			
        // echo "<script>alert('Ralat kemaskini status.');window.history.back();</script>";
    }
    $stmt->close();
} else {
	
	echo "...";
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Ralat!',
                    text: 'Data tidak lengkap.',
                    confirmButtonText: 'Cuba Lagi'
                }).then(() => {
                    window.location.href = '../pengurusan_sebutharga_bspt.php';
                });
            </script>";
			
    // echo "<script>alert('Data tidak lengkap.');window.history.back();</script>";
}
?>
