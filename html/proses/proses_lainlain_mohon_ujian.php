<?php

session_start();
include '../include/protected.php';
require '../config/db.php'; // Ensure correct path
require_once '../functions/functions.php';

$conn = getDbConnection();

$user_id = $_SESSION['user_id'];
$created_at = date("Y-m-d H:i:s"); 
$jenis_permohonan = 'Permohonan Lain-Lain Tidak Berbayar';

// Get data from form
$stride_id = $_POST['stride_id'] ?? '';
$test_request = $_POST['test_request'] ?? '';
$sampel = $_POST['sampel'] ?? '';
$bilangan = $_POST['bilangan'] ?? '';


// Insert into DB
$stmt = $conn->prepare("INSERT INTO pll_ujian_tidak_berbayar  
    (stride_id, jenis_ujian, sampel, bilangan_sampel, id_pemohon) 
    VALUES (?, ?, ?, ?, ?)");

$stmt->bind_param("sssss", $stride_id, $test_request, $sampel, $bilangan, $user_id,);

if ($stmt->execute()) {
	
	$stmt2 = $conn->prepare("INSERT INTO rekod_ujian (stride_id, jenis_permohonan) VALUES (?, ?)");
    $stmt2->bind_param("ss", $stride_id, $jenis_permohonan);
    $stmt2->execute();
	 
    logPLL($conn, $stride_id, "Mohon Ujian untuk STRIDE ID ".$stride_id."", $user_id);

    echo "<script>alert('Permohonan ujian berjaya dihantar!');window.history.back();</script>";
} else {
    echo "<script>alert('Gagal menghantar permohonan ujian.');window.history.back();</script>";
}
?>
 