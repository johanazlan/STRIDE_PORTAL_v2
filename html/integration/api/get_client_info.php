<?php
// require '../config/db.php';
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once CONFIG_PATH . '/db.php';


// $conn = getDbConnection();


$conn = getDbConnection();

// Define your expected API key
$expected_apikey = "QPjUx34B7W9ED8D$43jsefs92430sRE43943SDG4sk";

// Validate method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Only GET method is allowed."]);
    exit;
}

// Validate apikey and client_id
$apikey = $_GET['apikey'] ?? '';
$client_id = $_GET['client_id'] ?? null;

if ($apikey !== $expected_apikey) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized. Invalid API key."]);
    exit;
}

if (!$client_id || !is_numeric($client_id)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing or invalid client_id."]);
    exit;
}

// Fetch from applicants table
$stmt = $conn->prepare("SELECT applicants.name, applicants.designation, applicants.email, applicants.telephone, applicants.telephone_office,
applicants.address, applicants.company_name, lookup_kategori_pelanggan.nama as 'client_category'  FROM applicants, lookup_kategori_pelanggan 
WHERE applicants.category_id =  lookup_kategori_pelanggan.id 
AND applicants.id = ?");
$stmt->bind_param("s", $client_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Client not found."]);
    exit;
}

$data = $result->fetch_assoc();
echo json_encode(["status" => "success", "client" => $data]);
?>
 