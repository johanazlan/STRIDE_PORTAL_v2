<?php
session_start();
require '../config/db.php';
require '../functions/functions.php'; 
$conn = getDbConnection();

if (!isset($_POST['id'])) {
    $_SESSION['error'] = "Maklumat tidak lengkap.";
    header("Location: ../pengurusan_sebutharga.php");
    exit;
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
	die('CSRF validation failed');
    exit;
}

unset($_SESSION['csrf_token']);


$id = intval($_POST['id']);
// $id_bahagian = intval($_POST['id_bahagian']);
// $id_unit = intval($_POST['id_unit']);

// Get bahagian name
// $stmt = $conn->prepare("SELECT nama FROM lookup_bahagian_pengguna WHERE id = ?");
// $stmt->bind_param("i", $id_bahagian);
// $stmt->execute();
// $stmt->bind_result($nama_bahagian);
// $stmt->fetch();
// $stmt->close();

// Get unit name
// $stmt = $conn->prepare("SELECT nama FROM lookup_unit_pengguna WHERE id = ?");
// $stmt->bind_param("i", $id_unit);
// $stmt->execute();
// $stmt->bind_result($nama_unit);
// $stmt->fetch();
// $stmt->close();

// Update permohonan_sebutharga table
$stmt = $conn->prepare("UPDATE permohonan_sebutharga SET status = 'Waiting' WHERE id = ?");
$stmt->bind_param("i",  $id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Maklumat Unit berjaya disahkan.";
} else {
    $_SESSION['error'] = "Ralat semasa mengemaskini: " . $stmt->error;
}

$stmt->close();
header("Location: ../pengurusan_sebutharga.php");
exit;
?>
