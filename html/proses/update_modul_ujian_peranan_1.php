<?php
session_start();
include 'include/protected.php';

require '../config/db.php'; // Adjust path if needed

// Check if user is logged in and has permission
if (!isset($_SESSION['user_id']) || !isset($_POST['id'])) {
    $_SESSION['error'] = "Akses tidak sah.";
    header("Location: ../tugasan.php");
    exit;
}

$conn = getDbConnection();
$id = $_POST['id'];
$user_id = $_SESSION['user_id'];

// Sanitize & assign values
$rujukan_pelanggan = trim($_POST['rujukan_pelanggan']);
$rujukan_tender = trim($_POST['rujukan_tender']);
$ujian = trim($_POST['ujian']);
$lokasi_penyimpanan = trim($_POST['lokasi_penyimpanan']);
$penghantar_nama = trim($_POST['penghantar_nama']);
$penghantar_telefon = trim($_POST['penghantar_telefon']);
$penghantar_emel = trim($_POST['penghantar_emel']);
$ownership = trim($_POST['ownership']);
// Optional: add validation here if needed

try {
    $stmt = $conn->prepare("
        UPDATE permohonan_ujian
        SET 
            rujukan_pelanggan = ?,
            rujukan_tender = ?,
            ujian = ?,
            lokasi_penyimpanan = ?,
            penghantar_nama = ?,
            penghantar_telefon = ?,
            penghantar_emel = ?,
			ownership = ?,
            date_updated = NOW()
        WHERE id = ?
    ");

    $stmt->execute([
        $rujukan_pelanggan,
        $rujukan_tender,
        $ujian,
        $lokasi_penyimpanan,
        $penghantar_nama,
        $penghantar_telefon,
        $penghantar_emel,
		$ownership,
        $id
    ]);

    $_SESSION['success'] = "Maklumat permohonan berjaya dikemaskini.";
    // header("Location: ../tugasan.php");
	header("Location: " . ($_SERVER['HTTP_REFERER'] ?? "../tugasan.php"));
    exit;
} catch (Exception $e) {
    error_log("Update Error: " . $e->getMessage());
    $_SESSION['error'] = "Kemaskini gagal. Sila cuba lagi atau hubungi pentadbir.";
    // header("Location: ../tugasan.php");
	header("Location: " . ($_SERVER['HTTP_REFERER'] ?? "../tugasan.php"));
    exit;
}
