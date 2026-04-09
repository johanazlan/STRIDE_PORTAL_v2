<?php

declare(strict_types=1);

// Root folder project: /var/www/stride.sistem2u.my/html
define('APP_ROOT', realpath(__DIR__ . '/..'));      // /var/www/stride.sistem2u.my/html
define('PROJECT_ROOT', realpath(APP_ROOT . '/..')); // /var/www/stride.sistem2u.my

define('UPLOADS_BASE', PROJECT_ROOT . '/uploads');  // /var/www/stride.sistem2u.my/uploads
define('ELIMS_BASE', PROJECT_ROOT . '/elims');      // /var/www/stride.sistem2u.my/elims

define('CONFIG_PATH', APP_ROOT . '/config');
define('FUNCTIONS_PATH', APP_ROOT . '/functions');
define('PROSES_PATH', APP_ROOT . '/proses');
define('UPLOADS_PATH', APP_ROOT . '/uploads'); // kalau uploads dalam html

define('BASE_URL', 'https://stride.sistem2u.my');
define('API_BASE_URL', 'https://lims.com.my/eSMM/api');

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'adik');
define('DB_PASS', 'QuaSoFT123$#@!');
define('DB_NAME', 'esmmb_stride');

// Encryption key (ensure this is kept secret and secure)
define('ENCRYPTION_KEY', '2ac8b869e31986aba8a97c1c6bd951c1336713068d7fde526633dc6dbafe6f43'); 

// SMTP Credentials
define('SMTP_HOST','smtp.example.com');
define('SMTP_PORT',587);
define('SMTP_USER','your_email@example.com');
define('SMTP_PASS','your_email_password');


?>