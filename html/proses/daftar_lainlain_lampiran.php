<?php
session_start();
include '../include/protected.php';
require '../config/config.php'; // Ensure correct path
require '../config/db.php';

require_once '../classes/encryptor.php';
require_once '../functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);
$conn = getDbConnection();

$user_id   = $_SESSION['user_id'];
$stride_id = $_POST['stride_id'] ?? '';
$keterangan = $_POST['keterangan'] ?? '';
$lain_lain = $_POST['lain_lain_keterangan'] ?? '';
$final_keterangan = ($keterangan === 'Lain-Lain') ? $lain_lain : $keterangan;


$upload_dir = UPLOADS_BASE . '/pll_lampiran/';

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $original_name = $file['name'];
    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $allowed_extensions = ['pdf', 'docx', 'xlsx', 'pptx', 'png', 'jpg', 'jpeg', 'txt'];

    if (!in_array(strtolower($extension), $allowed_extensions)) {
        echo "...";
        echo "<script>
            Swal.fire({ icon: 'error', title: 'Jenis fail tidak dibenarkan!' })
            .then(() => window.history.back());
        </script>";
        exit;
    }

    $unique_name = uniqid('lampiran_', true) . '.' . $extension;
    $target_file = $upload_dir . '/' . $unique_name;

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        $stmt = $conn->prepare("INSERT INTO pll_lampiran (stride_id, new_file_name, original_file_name, keterangan, dimuat_naik_oleh) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $stride_id, $unique_name, $original_name, $final_keterangan, $user_id);

        if ($stmt->execute()) {
            $encrypted_id = $encryptor->encrypt($stride_id);
			
			logPLL($conn, $stride_id, "MUATNAIK LAMPIRAN - [$unique_name | $original_name | $final_keterangan]", $_SESSION['user_id']);
			
			
            echo "...";
            echo "<script>
                Swal.fire({ icon: 'success', title: 'Berjaya', text: 'Lampiran berjaya dimuat naik.' })
                .then(() => window.location.href = '../mohon_lain_utama.php?show=lampiran&id={$encrypted_id}');
            </script>";
        } else {
            echo "...";
            echo "<script>
                Swal.fire({ icon: 'error', title: 'Ralat DB', text: 'Gagal simpan ke pangkalan data.' })
                .then(() => window.history.back());
            </script>";
        }

        $stmt->close();
    } else {
        echo "...";
        echo "<script>
            Swal.fire({ icon: 'error', title: 'Ralat Upload', text: 'Gagal memuat naik fail.' })
            .then(() => window.history.back());
        </script>";
    }
}
?>
