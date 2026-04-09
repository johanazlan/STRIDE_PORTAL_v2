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


$id = intval($_POST['id']);
$id_bahagian = intval($_POST['id_bahagian']);
$nama = trim($_POST['nama']);
$ketua_unit = trim($_POST['ketua_unit']);
$emel = trim($_POST['emel']);
$stmt = $conn->prepare("UPDATE lookup_unit_pengguna SET id_bahagian = ?, 
nama = ?, ketua_unit = ? , emel = ? WHERE id = ?");
$stmt->bind_param("isssi", $id_bahagian, $nama, $ketua_unit, $emel, $id);
$stmt->execute();
header("Location: ../pengurusan_utiliti.php?show=unit");
 