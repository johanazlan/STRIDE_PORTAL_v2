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


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pengurusan_utiliti.php?show=bahagian");
    exit;
}

$id         = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nama       = filter_input(INPUT_POST, 'nama', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$pengarah   = filter_input(INPUT_POST, 'pengarah', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$emel       = filter_input(INPUT_POST, 'emel', FILTER_SANITIZE_EMAIL);
$kod        = filter_input(INPUT_POST, 'kod', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$pa         = filter_input(INPUT_POST, 'pa', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$emel_pa    = filter_input(INPUT_POST, 'emel_pa', FILTER_SANITIZE_EMAIL);

// Optional: trim everything
$nama = trim($nama);
$pengarah = trim($pengarah);
$emel = trim($emel);
$kod = trim($kod);
$pa = trim($pa);
$emel_pa = trim($emel_pa);



$stmt = $conn->prepare("
    UPDATE lookup_bahagian_pengguna 
    SET nama = ?, pengarah = ?, emel = ?, kod = ?, pa = ?, emel_pa = ?
    WHERE id = ?
");
$stmt->bind_param("ssssssi", $nama, $pengarah, $emel, $kod, $pa, $emel_pa, $id);
$stmt->execute();

$stmt->close();
$conn->close();

header("Location: ../pengurusan_utiliti.php?show=bahagian");
exit;
?>
