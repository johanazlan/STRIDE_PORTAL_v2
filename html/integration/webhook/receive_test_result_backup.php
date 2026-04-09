<?php

// require '/var/www/s1.zone82.com/html/config/db.php';
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';

// Gunakan constant yang dah siap ada dalam config.php
require_once CONFIG_PATH . '/db.php';
require_once FUNCTIONS_PATH . '/functions.php';

$expected_apikey = "QPjUx34B7W9ED8DllikJZDy+XKlALodGqnxbW/9iRGHEOzDAZtNjO0/H6IUGz1Zx";

$input = file_get_contents('php://input');
$input = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $input);
$data = json_decode($input, true);

// Log raw input
file_put_contents("test_webhook.log", "[" . date('Y-m-d H:i:s') . "] Incoming: " . $input . "\n", FILE_APPEND);

// Validate JSON structure
if (!$data || !isset($data['apikey']) || !isset($data['data'])) {
    http_response_code(400);
    echo json_encode(["status" => "failed", "message" => "Invalid payload"]);
    exit;
}

if ($data['apikey'] !== $expected_apikey) {
    http_response_code(403);
    echo json_encode(["status" => "failed", "message" => "Unauthorized"]);
    exit;
}

$conn = getDbConnection();
$payload = $data['data'];

$stride_id = $payload['stride_id'] ?? null;
$test_reference = $payload['test_reference'] ?? null;
$results = $payload['results'] ?? [];

$totalTestsCount = $payload['totalTestsCount'] ?? null;
$analysts = $payload['analysts'] ?? null;
$startdate = $payload['startdate'] ?? null;


if (!$stride_id || empty($results)) {
    http_response_code(422);
    echo json_encode(["status" => "failed", "message" => "Missing required fields"]);
    exit;
}

$inserted = 0;
$errors = 0;

foreach ($results as $result) {
    $result_file = $result['result_file'] ?? null;
    $result_date = $result['result_date'] ?? null;
	
	

    if (!$result_file || !$result_date) {
        continue;
    }

    // Check for duplicate
    $check = $conn->prepare("SELECT id FROM rekod_ujian WHERE stride_id = ? AND keputusan_ujian IS NULL OR keputusan_ujian = '' ");
    $check->bind_param("s", $stride_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows == 0) {
        $insert = $conn->prepare("INSERT INTO rekod_ujian (startdate, analysts, totalTestsCount, stride_id, 
		rujukan_ujian, keputusan_ujian, tarikh_keputusan, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Received')");
        $insert->bind_param("sssssss", $startdate, $analysts, $totalTestsCount, $stride_id, $test_reference, $result_file, $result_date);

        if ($insert->execute()) {
            $inserted++;
        } else {
            file_put_contents("test_webhook.log", "[" . date('Y-m-d H:i:s') . "] Insert error: " . $insert->error . "\n", FILE_APPEND);
            $errors++;
        }
        $insert->close();
    } else {
		$insert = $conn->prepare("UPDATE rekod_ujian SET startdate = ?, analysts = ?, totalTestsCount = ?,
		rujukan_ujian = ?, keputusan_ujian = ?, tarikh_keputusan = ?, status = 'Received' WHERE stride_id = ?");
        $insert->bind_param("sssssss", $startdate, $analysts, $totalTestsCount, $test_reference, $result_file, $result_date, $stride_id, );

        if ($insert->execute()) {
            $inserted++;
        } else {
            file_put_contents("test_webhook.log", "[" . date('Y-m-d H:i:s') . "] Insert error: " . $insert->error . "\n", FILE_APPEND);
            $errors++;
        }
        $insert->close();
	}
    $check->close();
}

// ✅ Update permohonan_ujian status
if ($inserted > 0) {
    $update = $conn->prepare("UPDATE permohonan_ujian SET status_keputusan_ujian = '1' WHERE stride_id = ?");
    $update->bind_param("s", $stride_id);
    $update->execute();
    $update->close();
	
	logPLL($conn, $stride_id, "Terima keputusan ujian dari eLIMS untuk STRIDE ID $portal_id", "eLIMS");

}

$response = [
    "status" => "success",
    "message" => "Processed",
    "inserted" => $inserted,
    "errors" => $errors
];

file_put_contents("test_webhook.log", "[" . date('Y-m-d H:i:s') . "] Response: " . json_encode($response) . "\n", FILE_APPEND);

echo json_encode($response);
?>
