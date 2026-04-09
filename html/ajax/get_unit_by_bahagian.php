<?php
require '../config/db.php';
$conn = getDbConnection();



$id_bahagian = $_GET['id_bahagian'] ?? 0;

$stmt = $conn->prepare("SELECT id, nama FROM lookup_unit_pengguna WHERE id_bahagian = ?");
$stmt->bind_param("i", $id_bahagian);
$stmt->execute();
$result = $stmt->get_result();

$units = [];
while ($row = $result->fetch_assoc()) {
    $units[] = $row;
}

echo json_encode($units);
