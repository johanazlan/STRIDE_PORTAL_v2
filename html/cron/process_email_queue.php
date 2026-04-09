<?php
// cron/process_email_queue.php

require_once __DIR__ . '/../functions/email_functions.php';

// Ambil batch emel pending
$batch = fetch_pending_batch(25); // boleh tukar limit ikut kesesuaian
if (!$batch) {
    echo "[".date('Y-m-d H:i:s')."] Tiada emel pending.\n";
    exit;
}

$sent = 0;
$failed = 0;

foreach ($batch as $row) {
    $ok = send_queue_row($row);
    if ($ok) {
        $sent++;
        echo "[".date('Y-m-d H:i:s')."] ✅ Sent to {$row['to_email']} (ID {$row['id']})\n";
    } else {
        $failed++;
        echo "[".date('Y-m-d H:i:s')."] ❌ Failed to {$row['to_email']} (ID {$row['id']})\n";
    }
}

echo "[".date('Y-m-d H:i:s')."] Done. Sent={$sent}, Failed={$failed}\n";
