<?php
declare(strict_types=1);

// Cron script: /var/www/s1.zone82.com/cron/process_email_quotation.php
// Tujuan:
// 1. Semak senarai_sebut_harga di mana quotation_expired_date TIDAK NULL
// 2. Jika expired hari ini → hantar emel "expired"
// 3. Jika akan expired 5 hari lagi → hantar emel "reminder"
// ================================================================

// require '/var/www/s1.zone82.com/html/config/db.php';
// require '/var/www/s1.zone82.com/html/functions/functions.php';
// require '/var/www/s1.zone82.com/html/functions/email_functions.php';

require_once __DIR__ . '/../config/config.php';

// 2. Gunakan constant yang sedia ada dalam config.php
require_once CONFIG_PATH . '/db.php';
require_once FUNCTIONS_PATH . '/functions.php';
require_once FUNCTIONS_PATH . '/email_functions.php';


 
$conn = getDbConnection();

// Dapatkan hari ini & +5 hari
$today    = date('Y-m-d');
$in5days  = date('Y-m-d', strtotime('+5 days'));

// Ambil rekod yang ada expired date
$sql = "SELECT id, portal_id, quotation_reference, quotation_expired_date
        FROM senarai_sebut_harga
        WHERE status_pembayaran = 'UNPAID'
		  AND quotation_expired_date IS NOT NULL
          AND quotation_expired_date != ''";
$res = $conn->query($sql);

if (!$res) {
    file_put_contents(__DIR__."/process_email_quotation.log",
        "[".date('Y-m-d H:i:s')."] Query failed: ".$conn->error."\n", FILE_APPEND);
    exit;
}

while ($row = $res->fetch_assoc()) {
    $expiredDate = date('Y-m-d', strtotime($row['quotation_expired_date']));
    $stride_id   = $row['portal_id'];
    $quotation_reference = $row['quotation_reference'];

    $templateCode = null;

    if ($expiredDate === $today) {
        // expired hari ini
        $templateCode = 'sending_expired_quotation';
    } elseif ($expiredDate === $in5days) {
        // akan expired 5 hari lagi
        $templateCode = 'sending_reminder_expired_quotation';
    } 

    if (!$templateCode) {
        continue; // skip kalau bukan hari ini atau 5 hari lagi
    }

    // ========== Dapatkan maklumat pemohon ==========
    $applicantSql = "SELECT a.name, a.email, a.address, a.company_name, 
                            b.nama AS bahagian, b.pengarah
                     FROM permohonan_ujian pu
                     JOIN applicants a ON pu.applicant_id = a.id
                     JOIN lookup_bahagian_pengguna b ON pu.ownership = b.id
                     WHERE pu.stride_id = ?
                     UNION
                     SELECT a.name, a.email, a.address, a.company_name, 
                            b.nama AS bahagian, b.pengarah
                     FROM permohonan_lain_lain pll
					 JOIN pll_permohonan pllp ON pllp.stride_id = pll.stride_id
                     JOIN applicants a ON pll.applicant_id = a.id
                     JOIN lookup_bahagian_pengguna b ON pllp.bahagian = b.id
                     WHERE pll.stride_id = ?";

    $stmt = $conn->prepare($applicantSql);
    $stmt->bind_param("ss", $stride_id, $stride_id);
    $stmt->execute();
    $appRes = $stmt->get_result();

    if ($appRow = $appRes->fetch_assoc()) {
        $name          = $appRow['name'];
        $email         = $appRow['email'];
        $address       = $appRow['address'];
        $company_name  = $appRow['company_name'];
        $nama_bahagian = $appRow['bahagian'];
        $nama_pengarah = $appRow['pengarah'];

        $data = [
            'nama_bahagian' => $nama_bahagian,
            'nama_pengarah' => $nama_pengarah,
            'stride_id'     => $stride_id,
            'quotation_reference' => $quotation_reference,
            'nama_pemohon'  => $name,
            'alamat_pemohon'=> $address,
            'nama_syarikat' => $company_name,
            'expired_date'  => $expiredDate,
        ];

        $attachments = []; // kalau ada file PDF nak attach boleh push kat sini

        $queueId = enqueue_email(
            toEmail:      $email,
            toName:       $name,
            templateCode: $templateCode,
            data:         $data,
            attachments:  $attachments,
            scheduleAt:   null,
            priority:     5
        );

        if ($queueId) {
            file_put_contents(__DIR__."/process_email_quotation.log",
                "[".date('Y-m-d H:i:s')."] Enqueued $templateCode to $email (stride_id=$stride_id)\n", FILE_APPEND);
        } else {
            
			file_put_contents(__DIR__."/process_email_quotation.log",
                "[".date('Y-m-d H:i:s')."] Failed to enqueue $templateCode (stride_id=$stride_id)\n", FILE_APPEND);
			
			file_put_contents(__DIR__ . "/process_email_quotation.log",
			"[".date('Y-m-d H:i:s')."] Data for stride_id=$stride_id : ".json_encode($data)."\n",
			FILE_APPEND);

	   }
    } else {
        file_put_contents(__DIR__."/process_email_quotation.log",
            "[".date('Y-m-d H:i:s')."] No applicant found for stride_id=$stride_id\n", FILE_APPEND);
    }
}
