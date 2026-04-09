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


$nama = trim($_POST['nama']);
$turn_around_time = intval($_POST['turn_around_time']);
$stmt = $conn->prepare("INSERT INTO lookup_jenis_ujian (nama, turn_around_time, status) VALUES (?, ?, '1')");
$stmt->bind_param("si", $nama, $turn_around_time);
$stmt->execute();
header("Location: ../pengurusan_utiliti.php?show=ujian");
