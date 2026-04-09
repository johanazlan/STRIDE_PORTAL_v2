<?php
session_start();
require '../config/config.php'; // Ensure correct path
require '../config/db.php';

$conn = getDbConnection();

// Ensure user is authenticated
if (!isset($_SESSION['user_id'])) {
    die("Akses ditolak.");
}

$user_id = $_SESSION['user_id'];
$created_at = date("Y-m-d H:i:s");

// Get form inputs
$type = 'Tender'; // Always tender in your current form
$tender_reference = $_POST['rujukan_tender'];
$test_request = $_POST['test_request'];
$tajuk = $_POST['tajuk'];
$sampel = $_POST['sampel'];
$bahagian = $_POST['bahagian'];
$status = 'Pending Bahagian'; 

$tender_reference = strtoupper(trim($tender_reference ?? ''));
$tajuk = strtoupper(trim($tajuk ?? ''));
 
// Handle file upload
$attachment_filename = null;

if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
    // $upload_dir = '/var/www/s1.zone82.com/uploads/sebutharga/';
	$upload_dir = UPLOADS_BASE . '/sebutharga/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $original_name = basename($_FILES['attachment']['name']);
    $unique_name = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $original_name);
    $target_file = $upload_dir . $unique_name;

    if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
        $attachment_filename = $unique_name;
    } else {
        die("Gagal memuat naik lampiran.");
    }
}


// Validate duplicate
$checkStmt = $conn->prepare("SELECT id FROM permohonan_sebutharga WHERE tender_reference = ?");
$checkStmt->bind_param("s", $tender_reference);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
	echo "..";
    echo "<script>
        window.onload = function() {
            Swal.fire({
                icon: 'error',
                title: 'Rujukan Sudah Wujud',
                text: 'Rujukan tender ini telah didaftarkan sebelum ini.',
                confirmButtonText: 'OK'
            }).then(() => {
                window.history.back();
            });
        };
    </script>";
    exit;
}

$statussebutharga = 'Pending';
// Insert into DB
$stmt = $conn->prepare("INSERT INTO permohonan_sebutharga 
    (user_id, type, tender_reference, test_request, attachment_filename, status, created_at, department, test_title, test_sample) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("isssssssss", $user_id, $type, $tender_reference, $test_request, $attachment_filename, $status, $created_at, $bahagian, $tajuk, $sampel);


if ($stmt->execute()) {
	
	$last_id = $conn->insert_id;
	$display_id = 'Q' . $last_id;

	$update = $conn->prepare("UPDATE permohonan_sebutharga SET portal_id = ? WHERE id = ?");
	$update->bind_param("si", $display_id, $last_id);
	$update->execute();

    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
	echo "..";
    echo "<script>
        Swal.fire({
            icon: 'success',
            title: 'Permohonan Dihantar',
            text: 'Permohonan sebut harga telah berjaya dihantar.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.location.href = '../pengurusan_sebutharga.php?success=1';
        });
    </script>";
    exit;
} else {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
	echo "..";
    echo "<script>
        Swal.fire({
            icon: 'error',
            title: 'Ralat Hantar Permohonan',
            text: 'Gagal menghantar permohonan: " . addslashes($stmt->error) . "',
            confirmButtonText: 'OK'
        }).then(() => {
            window.history.back();
        });
    </script>";
    exit;
}

?>
