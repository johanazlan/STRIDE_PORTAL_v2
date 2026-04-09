<?php

session_start();
include 'include/protected.php';

require '../config/db.php'; // Adjust path if needed
$conn = getDbConnection();

$stride_id = $_POST['stride_id'];
$daripada = $_POST['daripada'];
$kepada = $_POST['kepada'];
$catatan = trim($_POST['catatan']);

$user_id = $_SESSION['user_id']; 

// Start transaction
$conn->begin_transaction();

try {
    // 1. Insert rekod_kuiri
    $stmt1 = $conn->prepare("INSERT INTO rekod_kuiri (stride_id, daripada, kepada, catatan, tarikh_masa, user_id) VALUES (?, ?, ?, ?, NOW(), ?)");
    $stmt1->bind_param("sssss", $stride_id, $daripada, $kepada, $catatan, $user_id);
    $stmt1->execute();

    // 2. Update permohonan_ujian to set id_tindakan = 'Pengesah'
    $stmt2 = $conn->prepare("UPDATE permohonan_ujian SET id_tindakan = 'Pengesah' WHERE stride_id = ?");
    $stmt2->bind_param("s", $stride_id);
    $stmt2->execute();

    // Commit transaction
    $conn->commit();

    // Redirect
    $_SESSION['success'] = "Kuiri telah berjaya direkod.";
	header("Location: " . ($_SERVER['HTTP_REFERER'] ?? "../tugasan.php"));
    exit;

} catch (Exception $e) {
    // Rollback if error
    $conn->rollback();
    // echo "Ralat: " . $e->getMessage();
	$_SESSION['error'] = "Merekod kuiri gagal. Sila cuba lagi atau hubungi pentadbir.";
	header("Location: " . ($_SERVER['HTTP_REFERER'] ?? "../tugasan.php"));
}

$stmt1->close();
$stmt2->close();
$conn->close();
