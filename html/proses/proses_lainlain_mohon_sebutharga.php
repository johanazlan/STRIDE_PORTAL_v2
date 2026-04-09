<?php

session_start();
include '../include/protected.php';
require '../config/config.php'; // Ensure correct path
require '../config/db.php'; // Ensure correct path
require_once '../functions/functions.php';

$conn = getDbConnection();

$user_id = $_SESSION['user_id'];
$created_at = date("Y-m-d H:i:s"); 
$status = 'Waiting';
$type = 'Lain-Lain';
$tender_reference = '';

// Get data from form
$test_request = $_POST['test_request'] ?? '';
$tajuk = $_POST['tajuk'] ?? '';
$sampel = $_POST['sampel'] ?? '';
$bahagian = $_POST['bahagian'] ?? '';
$unit = $_POST['unit'] ?? '';
$kod_bahagian = $_POST['kod_bahagian'] ?? '';
$kod_unit = $_POST['kod_unit'] ?? '';
$stride_id = $_POST['stride_id'] ?? '';
$bilangan = $_POST['bilangan'] ?? '';

// Handle file upload
$attachment_filename = null;

if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
    // $upload_dir = '/var/www/s1.zone82.com/uploads/sebutharga/';
	
	$upload_dir = UPLOADS_BASE . '/sebutharga/';
	
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $original_name = basename($_FILES['attachment']['name']);
    $unique_name = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $original_name);
    $target_file = $upload_dir . $unique_name;

    if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
        $attachment_filename = $unique_name;
    } else {
        die("Gagal memuat naik lampiran.");
    }
}

// Insert into DB
$stmt = $conn->prepare("INSERT INTO permohonan_sebutharga 
    (portal_id, user_id, type, tender_reference, test_request, attachment_filename, status, created_at, department, unit, kod_department, kod_unit,  test_title, test_sample, total_sample) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("sisssssssssssss", $stride_id, $user_id, $type, $tender_reference, $test_request, $attachment_filename, $status, $created_at, $bahagian,  $unit, $kod_bahagian,  $kod_unit, $tajuk, $sampel, $bilangan);

if ($stmt->execute()) {
    // Update portal_id
    // $last_id = $conn->insert_id;
    // $display_id = 'Q' . $last_id;
    // $update = $conn->prepare("UPDATE permohonan_sebutharga SET portal_id = ? WHERE id = ?");
    // $update->bind_param("si", $display_id, $last_id);
    // $update->execute();
		logPLL($conn, $stride_id, "Mohon Sebut Harga untuk STRIDE ID ".$stride_id."", $user_id);

    echo "<script>alert('Permohonan sebut harga berjaya dihantar!');window.history.back();</script>";
} else {
    echo "<script>alert('Gagal menghantar permohonan.');window.history.back();</script>";
}
?>
 