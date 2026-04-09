<?php
require '../config/db.php';
require '../functions/functions.php';
session_start();

$conn = getDbConnection();

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
	die('CSRF validation failed');
    exit;
}

unset($_SESSION['csrf_token']);


$id_bahagian = intval($_POST['id_bahagian']);
$nama = trim($_POST['nama']);
$stmt = $conn->prepare("INSERT INTO lookup_unit_pengguna (id_bahagian, nama, status) VALUES (?, ?, '1')");
$stmt->bind_param("is", $id_bahagian, $nama);
$stmt->execute();
header("Location: ../pengurusan_utiliti.php?show=unit");
  