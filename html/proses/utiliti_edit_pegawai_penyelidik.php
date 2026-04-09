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

$id = (int)($_POST['id'] ?? 0);
$nama = trim($_POST['nama'] ?? '');
$bahagian_id = (int)($_POST['bahagian_id'] ?? 0);
$unit_id = (int)($_POST['unit_id'] ?? 0);
$emel = trim($_POST['emel'] ?? '');
$telefon = trim($_POST['telefon'] ?? '');
$status = ($_POST['status'] ?? '1') === '0' ? '0' : '1';

$stmt = $conn->prepare("
    UPDATE pegawai_penyelidik
    SET nama = ?, bahagian_id = ?, unit_id = ?, emel = ?, telefon = ?, status = ?
    WHERE id = ?
");
$stmt->bind_param("siisssi", $nama, $bahagian_id, $unit_id, $emel, $telefon, $status, $id);
$stmt->execute();
$stmt->close();

header("Location: ../pengurusan_utiliti.php?show=pegawai-penyelidik");
exit;
