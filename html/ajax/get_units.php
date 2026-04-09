<?php
require '../config/db.php'; // Adjust path if needed

$conn = getDbConnection();

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['bahagian_id'])) {
    $bahagian_id = intval($_POST['bahagian_id']); // Ensure it's an integer

    $query = "SELECT id, nama FROM lookup_unit_pengguna WHERE id_bahagian = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $bahagian_id);
    $stmt->execute();
    $result = $stmt->get_result();

    echo '<option value="">-- Pilih Unit --</option>';
    while ($row = $result->fetch_assoc()) {
        echo '<option value="' . htmlspecialchars($row['id']) . '">' . htmlspecialchars($row['nama']) . '</option>';
    }

    $stmt->close();
}
?>
