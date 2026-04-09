<?php

require_once(__DIR__ . '/../config/db.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Go one level up to access include/PHPMailer
require_once __DIR__ . '/../include/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../include/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../include/PHPMailer/src/SMTP.php';

function send_email($to, $subject, $bodyHtml, $task = '', $bodyPlain = '') {

	global $conn;
	
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'mediksoft.app@gmail.com';     // Your Gmail
        $mail->Password   = 'metgvyatyrznpmpk';        // App password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Sender & recipient
        $mail->setFrom('mediksoft.app@gmail.com', "Sistem eSMMB STRIDE");
        $mail->addAddress($to);
	
		        if ($task == 'Jana Aduan') {
            $sql = "SELECT email FROM users WHERE role = 'Admin' AND email IS NOT NULL AND email != '' AND status = 'Active'";
            $result = $conn->query($sql);

            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $mail->addBCC($row['email']);
                }
            }
        }


        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyHtml;
        $mail->AltBody = $bodyPlain ?: strip_tags($bodyHtml);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email gagal: {$mail->ErrorInfo}");
        return false;
    }
}
