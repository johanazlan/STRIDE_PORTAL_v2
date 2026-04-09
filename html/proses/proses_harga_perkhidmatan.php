<?php
session_start();
include '../include/protected.php';
require '../config/config.php'; // Ensure correct path
require '../config/db.php';

$conn = getDbConnection();
$user_id = $_SESSION['user_id'] ?? '';

// Lokasi simpan fail
// $upload_dir = "/var/www/s1.zone82.com/elims/";
$upload_dir = ELIMS_BASE . '/';

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $original_name = $file['name'];
    $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

    if ($extension !== 'pdf') {
        echo "<script>
            Swal.fire({ icon: 'error', title: 'Jenis fail tidak dibenarkan!', text: 'Hanya PDF dibenarkan.' })
            .then(() => window.history.back());
        </script>";
        exit;
    }

    // Fail baru
    $unique_name = 'harga_perkhidmatan'. '.' . $extension; // uniqid('harga_', true) . '.' . $extension;
    $target_file = $upload_dir . $unique_name;

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        // Update field harga_perkhidmatan (andaian table hanya ada 1 rekod sahaja)
        $stmt = $conn->prepare("UPDATE utilities SET harga_perkhidmatan = ?, updated_by = ?, updated_at = NOW() LIMIT 1");
        $stmt->bind_param("ss", $unique_name, $user_id);

        if ($stmt->execute()) {
echo "...";
            echo "<script>
                Swal.fire({ icon: 'success', title: 'Berjaya', text: 'Harga perkhidmatan berjaya dikemaskini.' })
                .then(() => window.location.href = '../index.php?show=harga');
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
