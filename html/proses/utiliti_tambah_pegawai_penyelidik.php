<?php
require '../config/db.php';
require '../functions/functions.php';
session_start();

$conn = getDbConnection();

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    die('CSRF validation failed');
}

unset($_SESSION['csrf_token']);

$nama = trim($_POST['nama'] ?? '');
$bahagian_id = (int)($_POST['bahagian_id'] ?? 0);
$unit_id = (int)($_POST['unit_id'] ?? 0);
$emel = trim($_POST['emel'] ?? '');
$telefon = trim($_POST['telefon'] ?? '');

$stmt = $conn->prepare("
    INSERT INTO pegawai_penyelidik (nama, bahagian_id, unit_id, emel, telefon, status)
    VALUES (?, ?, ?, ?, ?, '1')
");
$stmt->bind_param("siiss", $nama, $bahagian_id, $unit_id, $emel, $telefon);
$stmt->execute();
$stmt->close();

header("Location: ../pengurusan_utiliti.php?show=pegawai-penyelidik");
exit;
