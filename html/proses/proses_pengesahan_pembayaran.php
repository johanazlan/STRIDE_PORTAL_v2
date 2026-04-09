<?php
session_start();
include '../include/protected.php';
require '../config/config.php'; // Ensure correct path
require_once '../config/db.php';
require_once '../functions/functions.php'; 
// require '/var/www/s1.zone82.com/html/functions/email_functions.php';

require_once FUNCTIONS_PATH . '/email_functions.php';

$conn = getDbConnection();

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
	die('CSRF validation failed');
    exit;
}

unset($_SESSION['csrf_token']);

$stride_id = $_POST['stride_id'];
$jumlah = $_POST['jumlah'];
$sebutharga = $_POST['sebutharga'];
$ordertype = $_POST['ordertype'];
$ordercat = $_POST['ordercat'];

$catatan = trim($_POST['catatan']);
$status = $_POST['status'];
$pegawai_sah = $_SESSION['user_id'];
$rujukan_bayaran = trim($_POST['rujukan_bayaran']);
$filename = null;

$today = date('d-m-Y');

// Handle file upload
// Handle file upload
if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] === UPLOAD_ERR_OK) {
    // Allowed MIME types and extensions
    $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
    $allowedExts  = ['pdf', 'jpg', 'jpeg', 'png'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($_FILES['dokumen']['tmp_name']);
    $ext = strtolower(pathinfo($_FILES['dokumen']['name'], PATHINFO_EXTENSION));

    if (!in_array($mimeType, $allowedMimes) || !in_array($ext, $allowedExts)) {
        $_SESSION['error'] = "Hanya fail PDF, JPG dan PNG dibenarkan.";
        header("Location: ../pengurusan_kewangan.php");
        exit;
    }

    // $uploadDir = "/var/www/s1.zone82.com/uploads/kewangan/";
	$uploadDir = UPLOADS_BASE . '/kewangan/';
	
	

    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
        chown($uploadDir, 'www-data');
        chgrp($uploadDir, 'www-data');
    }

    // Save the file with original extension
    $safeName = uniqid('bayaran_') . '.' . $ext;
    $targetFile = $uploadDir . $safeName;

    if (move_uploaded_file($_FILES['dokumen']['tmp_name'], $targetFile)) {
        $filename = $safeName;
    } else {
        $_SESSION['error'] = "Gagal memuat naik dokumen bayaran.";
        header("Location: ../pengurusan_kewangan.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Sila muat naik dokumen bayaran.";
    header("Location: ../pengurusan_kewangan.php");
    exit;
}




// Insert into rekod_bayaran
$query = "INSERT INTO rekod_bayaran 
(portal_id, quotation_reference, jumlah, catatan_sah,  pegawai_sah, rujukan_bayaran, dokumen)
VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($query);
$stmt->bind_param("ssdsiss", $stride_id,$sebutharga, $jumlah, $catatan,  $pegawai_sah, $rujukan_bayaran, $filename);

if ($stmt->execute()) {
    // Get the last inserted ID
    $id = $conn->insert_id;
	


	if($ordercat == 'UJIAN') {
    // Update permohonan_ujian with the payment info
    $stmt = $conn->prepare("UPDATE permohonan_ujian SET status_mohon_ujian = '1' WHERE stride_id = ?");
    $stmt->bind_param("s", $stride_id);
    $stmt->execute();
	
	$stmt2 = $conn->prepare("INSERT INTO rekod_ujian (stride_id, rujukan_sebutharga, jenis_permohonan) VALUES (?, ?, ?)");
    $stmt2->bind_param("sss", $stride_id, $sebutharga, $ordertype);
    $stmt2->execute();
	
	$stmt = $conn->prepare("UPDATE senarai_sebut_harga SET status_pembayaran = 'PAID',  id_pembayaran = ? WHERE portal_id = ? AND quotation_reference = ?");
    $stmt->bind_param("iss", $id, $stride_id, $sebutharga);
    $stmt->execute();
	
	} else {
	
	$stmt = $conn->prepare("UPDATE senarai_sebut_harga SET status_pembayaran = 'PAID',  id_pembayaran = ? WHERE portal_id = ? AND quotation_reference = ?");
    $stmt->bind_param("iss", $id, $stride_id, $sebutharga);
    $stmt->execute();
	
	$stmt2 = $conn->prepare("INSERT INTO rekod_ujian (stride_id, rujukan_sebutharga, jenis_permohonan) VALUES (?, ?, ?)");
    $stmt2->bind_param("sss", $stride_id, $sebutharga, $ordertype);
    $stmt2->execute();
	
	}
	
	logPLL($conn, $stride_id, "Pengesahan pembayaran telah dibuat", $_SESSION['user_id']);
	
	//// mula emel dari sini
	
$templateCode = 'send_payment_confirmation';
$attachments = [];

    $sql = "SELECT a.company_name, b.nama as bahagian, 
	b.emel as 'emel_pengarah', c.ketua_unit, c.emel as 'emel_ku',
	b.pa, b.emel_pa
			FROM permohonan_ujian pu
            JOIN applicants a ON pu.applicant_id = a.id
			JOIN lookup_bahagian_pengguna b ON pu.ownership = b.id
			JOIN lookup_unit_pengguna c ON pu.unit_ownership = c.id
            WHERE pu.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $stride_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {

        $company_name = $row['company_name'];
		$nama_bahagian = $row['bahagian'];
		$emel_pengarah = $row['emel_pengarah'];
		$nama_ketua_unit = $row['ketua_unit'];
		$emel_ketua_unit = $row['emel_ku'];
		$pa = $row['pa'];
		$emel_pa = $row['emel_pa'];

        $data = [
				  'nama_bahagian' => $nama_bahagian,
				  'nama_ketua_unit' => $nama_ketua_unit,
				  'emel_pengarah' => $emel_pengarah,
				  'emel_ketua_unit' => $emel_ketua_unit,
				  'stride_id' => $stride_id,
				  'nama_syarikat'     => $company_name,
				  'rujukan_sebutharga' => $sebutharga,
				  'tarikh_bayaran' => $today
				];
				
		$data2 = [ 
				  'nama_bahagian' => $nama_bahagian,
				  'nama_ketua_unit' => $pa,
				  'emel_pengarah' => $emel_pengarah,
				  'emel_ketua_unit' => $emel_pa,
				  'stride_id' => $stride_id,
				  'nama_syarikat'     => $company_name,
				  'rujukan_sebutharga' => $sebutharga,
				  'tarikh_bayaran' => $today
				];



// 5) Enqueue
$queueId = enqueue_email(
  toEmail:      $emel_ketua_unit,
  toName:       $nama_ketua_unit,
  templateCode: $templateCode,
  data:         $data,
  attachments:  $attachments,
  scheduleAt:   null,
  priority:     5
); 

$queueId2 = enqueue_email(
  toEmail:      $emel_pa,
  toName:       $pa,
  templateCode: $templateCode,
  data:         $data2,
  attachments:  $attachments,
  scheduleAt:   null,
  priority:     5
); 



    } else {
        // log jika tiada rekod jumpa
        file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] No applicant found for stride_id=$stride_id\n", FILE_APPEND);
    }
	
	
	
	$sql = "SELECT a.company_name, b.nama as bahagian, 
	b.emel as 'emel_pengarah', c.ketua_unit, c.emel as 'emel_ku',
	b.pa, b.emel_pa
            FROM permohonan_lain_lain pll
			JOIN pll_permohonan pllp ON pllp.stride_id = pll.stride_id
            JOIN applicants a ON pll.applicant_id = a.id
			JOIN lookup_bahagian_pengguna b ON pllp.bahagian = b.id
			JOIN lookup_unit_pengguna c ON pllp.unit = c.id
            WHERE pll.stride_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $stride_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $company_name = $row['company_name'];
		$nama_bahagian = $row['bahagian'];
		$emel_pengarah = $row['emel_pengarah'];
		$nama_ketua_unit = $row['ketua_unit'];
		$emel_ketua_unit = $row['emel_ku'];
				$pa = $row['pa'];
		$emel_pa = $row['emel_pa'];

        $data = [
				  'nama_bahagian' => $nama_bahagian,
				  'nama_ketua_unit' => $nama_ketua_unit,
				  'emel_pengarah' => $emel_pengarah,
				  'emel_ketua_unit' => $emel_ketua_unit,
				  'stride_id' => $stride_id,
				  'nama_syarikat'     => $company_name,
				  'rujukan_sebutharga' => $sebutharga,
				  'tarikh_bayaran' => $today
				];
				
		$data2 = [
				  'nama_bahagian' => $nama_bahagian,
				  'nama_ketua_unit' => $pa,
				  'emel_pengarah' => $emel_pengarah,
				  'emel_ketua_unit' => $emel_pa,
				  'stride_id' => $stride_id,
				  'nama_syarikat'     => $company_name,
				  'rujukan_sebutharga' => $sebutharga,
				  'tarikh_bayaran' => $today
				];


 
// 5) Enqueue
$queueId = enqueue_email(
  toEmail:      $emel_ketua_unit,
  toName:       $nama_ketua_unit, 
  templateCode: $templateCode,
  data:         $data,
  attachments:  $attachments,
  scheduleAt:   null,
  priority:     5
); 

$queueId2 = enqueue_email(
  toEmail:      $emel_pa,
  toName:       $pa,
  templateCode: $templateCode,
  data:         $data2,
  attachments:  $attachments,
  scheduleAt:   null,
  priority:     5
);



    } else {
        // log jika tiada rekod jumpa
        file_put_contents("quotation_webhook.log", "[" . date('Y-m-d H:i:s') . "] No applicant found for stride_id=$stride_id\n", FILE_APPEND);
    }
	
    
	
	
	//// tamat emel hingga sini

    $_SESSION['success'] = "Rekod pembayaran berjaya disahkan.";
} else {
    $_SESSION['error'] = "Ralat: " . $stmt->error;
}

  
$stmt->close();
header("Location: ../pengurusan_kewangan.php");
exit;
?>
