<?php

// /test_send_email.php

// ====== Adjust path ikut projek brother ======
require_once __DIR__ . '/../../config/db.php';
// require_once __DIR__ . '/config/email.php';
require_once __DIR__ . '/../../functions/email_functions.php';


// 1) Penerima
$toEmail = 'addin.rusken@gmail.com';
$toName  = 'Ali';


// 2) Kod template yang sudah wujud dalam `email_templates`
$templateCode = 'sample_invoice';

// 3) Data hardcode untuk placeholder
$data = [
  'name'       => 'Ali',
  'invoice_no' => 'INV-2025-0001',
  'account_no' => '1234567890',
  'amount'     => '249.00',
  'due_date'   => '2025-10-31',
];

// 4) Lampiran (relative kepada SECURE_ATTACH_BASE)
// File sebenar = /var/www/s1.zone82.com/elims/xxxx.pdf
$attachments = ['harga_perkhidmatan.pdf'];

// 5) Enqueue
$queueId = enqueue_email(
  toEmail:      $toEmail,
  toName:       $toName,
  templateCode: $templateCode,
  data:         $data,
  attachments:  $attachments,
  scheduleAt:   null,
  priority:     5
); 

// 6) Output
if ($queueId) {
  echo "✅ Enqueued ID #{$queueId} (status: pending). Cron akan hantar dengan attachment.";
} else {
  echo "❌ Gagal enqueue. Semak template atau path lampiran.";
} 