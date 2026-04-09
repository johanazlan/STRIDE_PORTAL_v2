<?php
session_start();
include '../include/protected.php';
require '../config/db.php';
require_once '../config/config.php';
require_once '../classes/encryptor.php';
require_once '../functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

$conn = getDbConnection();

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Get input from POST
$applicant_id   = intval($_POST['applicant_id'] ?? 0);
$name           = clean_input($_POST['name'] ?? '');
$category_id    = intval($_POST['applicant_type'] ?? 0);
$company_name   = clean_input($_POST['company_name'] ?? '');
$jawatan        = clean_input($_POST['jawatan'] ?? '');
$email          = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$telephone      = clean_input($_POST['telephone'] ?? '');
$telephone_office  = clean_input($_POST['telephone_office'] ?? '');
$address        = clean_input($_POST['address'] ?? '');
$stride_id        = clean_input($_POST['stride_id'] ?? '');
// $bahagian_id = clean_input($_POST['bahagian_id'] ?? '');
// $unit_id = clean_input($_POST['unit_id'] ?? '');

$bahagian_id = isset($_POST['bahagian_id']) && is_numeric($_POST['bahagian_id']) ? (int) $_POST['bahagian_id'] : null;
$unit_id     = isset($_POST['unit_id']) && is_numeric($_POST['unit_id']) ? (int) $_POST['unit_id'] : null;

$encrypted_id = $encryptor->encrypt($stride_id);

// Validate required fields
if (!$applicant_id || !$name || !$category_id) {
    echo "...";
    echo "<script>
        Swal.fire({
            icon: 'warning',
            title: 'Maklumat Tidak Lengkap',
            text: 'Sila pastikan semua medan diisi.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.history.back();
        });
    </script>";
    exit;
}

// Update the applicant record
$query = "
    UPDATE applicants SET
        stride_bahagian = ?, 
		stride_unit = ?,
		category_id = ?,
        name = ?,
        designation = ?,
        company_name = ?,
        email = ?,
        telephone = ?,
        address = ?,
        date_updated = NOW(), telephone_office = ?
    WHERE id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ssisssssssi", $bahagian_id, $unit_id, $category_id, $name, $jawatan, $company_name, $email, $telephone, $address, $telephone_office, $applicant_id);

if ($stmt->execute()) {
	
	logPLL($conn, $stride_id, "KEMASKINI REKOD PELANGGAN - [$category_id | $name | $jawatan | $company_name | $email | $telephone | $address | $applicant_id]", $_SESSION['user_id']);
	
    echo "...";
    echo "<script>
        Swal.fire({
            icon: 'success',
            title: 'Kemaskini Berjaya',
            text: 'Maklumat pelanggan telah dikemaskini.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.location.href = '../mohon_lain_utama.php?id=$encrypted_id';
        });
    </script>";
} else { 
    echo "...";
    echo "<script>
        Swal.fire({
            icon: 'error',
            title: 'Ralat Kemaskini',
            text: 'Gagal mengemaskini maklumat pelanggan.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.history.back();
        });
    </script>";
}

$stmt->close();
?>
