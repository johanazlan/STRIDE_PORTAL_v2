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
$nama = trim($_POST['nama']);
$url = trim($_POST['url']);
$stmt = $conn->prepare("UPDATE akses_sistem SET nama = ?, url = ? WHERE id = ?");
$stmt->bind_param("ssi", $nama, $url, $id);
$stmt->execute();
header("Location: ../pengurusan_utiliti.php?show=sistem"); 
