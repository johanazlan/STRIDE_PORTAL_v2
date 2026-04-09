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
$kod = trim($_POST['kod']);
$turn_around_time = intval($_POST['turn_around_time']);
$stmt = $conn->prepare("UPDATE lookup_jenis_perkhidmatan_lain SET nama = ?, kod = ?, turn_around_time = ? WHERE id = ?");
$stmt->bind_param("ssii", $nama, $kod, $turn_around_time, $id);
$stmt->execute();
header("Location: ../pengurusan_utiliti.php?show=perkhidmatan");
