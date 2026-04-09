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
$kod = trim($_POST['kod']);
$turn_around_time = intval($_POST['turn_around_time']);
$stmt = $conn->prepare("INSERT INTO lookup_jenis_perkhidmatan_lain (nama, kod, turn_around_time, status) VALUES (?, ?, ?, '1')");
$stmt->bind_param("ssi", $nama, $kod, $turn_around_time);
$stmt->execute();
header("Location: ../pengurusan_utiliti.php?show=perkhidmatan");
