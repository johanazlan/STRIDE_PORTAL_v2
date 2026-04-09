<?php
require '../config/db.php';

$conn = getDbConnection();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $bahagian_id = intval($_POST['bahagian_id'] ?? 0);
    $unit_id = intval($_POST['unit_id'] ?? 0);

    $stmt = $conn->prepare("SELECT id, name, jawatan, email FROM users WHERE bahagian = ? AND unit = ? ORDER BY name ASC");
    $stmt->bind_param("ii", $bahagian_id, $unit_id);
    $stmt->execute();
    $result = $stmt->get_result();

    echo '<option value="">-- Pilih Pegawai --</option>';
    while ($row = $result->fetch_assoc()) {
        echo '<option value="' . $row['id'] . '" data-jawatan="' . htmlspecialchars($row['jawatan']) . '" data-emel="' . htmlspecialchars($row['email']) . '" data-name="' . htmlspecialchars($row['name']) . '">' . htmlspecialchars($row['name']) . '</option>';
    }

    $stmt->close();
}
?>
