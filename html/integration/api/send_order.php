<?php
require '../../config/db.php';

$conn = getDbConnection();

// Fetch PENDING requests
$query = "SELECT * FROM integration_queue WHERE status = 'PENDING' LIMIT 10"; 
$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    
    // Convert new lines into proper JSON format
    $test_request_cleaned = str_replace("\n", "\\n", trim($row['test_request']));

    // Prepare JSON payload
    $payload = [
        "apikey" => "QPjUx34B7W9ED8DllikJZDy+XKlALodGqnxbW/9iRGHEOzDAZtNjO0/H6IUGz1Zx",
        "data" => [
            "action" => "ORDER",
            "stride_id" => $row['stride_id'],
            "branch" => $row['branch'],
            "department" => $row['department'],
            "order_type" => $row['order_type'],
            "tender" => $row['tender'],
            "tender_ref" => $row['tender_ref'],
            "test_request" => $test_request_cleaned // Preserved paragraph format
        ]
    ];

    $ch = curl_init("https://external-api.com/receive_order");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200) {
        // Update status to SUCCESS
        $update = "UPDATE integration_queue SET status = 'SUCCESS', response = ? WHERE id = ?";
        $stmt = $conn->prepare($update);
        $stmt->bind_param("si", $response, $row['id']);
        $stmt->execute();
    } else {
        // Update status to FAILED
        $update = "UPDATE integration_queue SET status = 'FAILED', response = ? WHERE id = ?";
        $stmt = $conn->prepare($update);
        $stmt->bind_param("si", $response, $row['id']);
        $stmt->execute();
    }
}

echo "Processed " . $result->num_rows . " orders.";
?>
