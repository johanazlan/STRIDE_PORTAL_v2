<?php

// define('SMTP_HOST', 'smtp.gmail.com');
// define('SMTP_PORT', 587);
// define('SMTP_USER', 'mediksoft.app@gmail.com');
// define('SMTP_PASS', 'metgvyatyrznpmpk');
// define('SMTP_FROM', 'mediksoft.app@gmail.com');
// define('SMTP_FROM_NAME', 'Sistem eSMMB STRIDE');
 

if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 587);
if (!defined('SMTP_USER')) define('SMTP_USER', 'mediksoft.app@gmail.com');
if (!defined('SMTP_PASS')) define('SMTP_PASS', 'metgvyatyrznpmpk');

if (!defined('SMTP_FROM')) define('SMTP_FROM', 'mediksoft.app@gmail.com');
if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'Sistem eSMMB STRIDE');

define('SECURE_ATTACH_BASE', '/var/www/stride.sistem2u.my/elims');
define('MAX_RETRY', 3);

		// $mail->isSMTP();
        // $mail->Host       = 'smtp.gmail.com';
        // $mail->SMTPAuth   = true;
        // $mail->Username   = 'mediksoft.app@gmail.com';     // Your Gmail
        // $mail->Password   = 'metgvyatyrznpmpk';        // App password
        // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        // $mail->Port       = 587;