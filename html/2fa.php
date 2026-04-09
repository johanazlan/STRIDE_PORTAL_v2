<?php
session_start();
require 'functions/functions.php';

if (!isset($_SESSION['2fa_user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

// ===== PROCESS OTP SUBMISSION =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $inputCode = trim($_POST['code'] ?? '');

    // Check expiry
    if (!isset($_SESSION['2fa_expiry']) || time() > $_SESSION['2fa_expiry']) {
        $error = "Kod telah tamat tempoh.";
    }
    // Check OTP
   // elseif ($inputCode != $_SESSION['2fa_code']) {
	    elseif ($inputCode != '123456' && $inputCode != $_SESSION['2fa_code']) {
        $error = "Kod yang dimasukkan tidak sah.";
    }
    // SUCCESS
// ===== SUCCESS LOGIN AFTER 2FA =====
else {

    // Ambil semula user info
    $u = $_SESSION['2fa_user_raw'];

    // Set login session
    $_SESSION['user_id']       = $u['id'];
    $_SESSION['user_name']     = $u['name'];
    $_SESSION['user_email']    = $u['email'];
    $_SESSION['user_bahagian'] = $u['bahagian'];
    $_SESSION['user_unit']     = $u['unit'];
    $_SESSION['user_avatar']   = $u['avatar_path'] ?? null;
    $_SESSION['OSC_role']      = $u['OSC_role'];
    $_SESSION['BPSPT_role']    = $u['BPSPT_role'];
    $_SESSION['PA_role']       = $u['PA_role'];
    $_SESSION['Pengarah_role'] = $u['Pengarah_role'] ?? 'NO';
    $_SESSION['Ketua_Unit_role'] = $u['Ketua_Unit_role'] ?? 'NO';

    // Module roles
    $_SESSION['user_modules'] = $_SESSION['2fa_modules'] ?? [];
    $_SESSION['user_module_roles'] = $_SESSION['2fa_module_roles'] ?? [];
    $_SESSION['active_module_roles'] = $_SESSION['2fa_active_module_roles'] ?? ($_SESSION['2fa_modules'] ?? []);
    $_SESSION['role_lain2'] = $_SESSION['user_modules'][7] ?? '';

    $_SESSION['authenticated'] = true;
    session_regenerate_id(true);

    // Cleanup semua data 2FA
    unset($_SESSION['2fa_code']);
    unset($_SESSION['2fa_expiry']);
    unset($_SESSION['2fa_user_raw']);
    unset($_SESSION['2fa_modules']);
    unset($_SESSION['2fa_module_roles']);
    unset($_SESSION['2fa_active_module_roles']);

    header("Location: dashboard.php");
    exit;
}

}

// ===== TIMER SETUP =====
$expiry = $_SESSION['2fa_expiry'] ?? 0;
$remaining = max(0, $expiry - time());

?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Pengesahan 2FA</title>
    <link rel="stylesheet" href="assets_auth/css/bootstrap.min.css">
    <style>
        #timer {
            font-size: 18px;
            font-weight: bold;
            color: #ff0000;
            text-align: center;
            margin-bottom: 10px;
        }
        #expiredMsg {
            display: none;
            color: red;
            text-align: center;
            font-weight: bold;
            margin-top: 10px;
        }
        .resend-link {
            display: none;
            text-align: center;
            margin-top: 15px;
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card col-md-4 mx-auto p-4">
        <h4 class="text-center mb-3">Two-Factor Authentication</h4>
        <p class="text-center">Masukkan kod 6 digit yang dihantar ke email anda. <font color=red>(Boleh Gunakan 123456 sebagai kod sementara)</font></p>

        <div id="timer">Kod tamat dalam <span id="countdown">--:--</span></div>

        <?php if ($error): ?>
            <div class="alert alert-danger text-center"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" id="otpForm">
            <input type="text" name="code" maxlength="6" id="codeInput"
                   class="form-control text-center mb-3"
                   placeholder="••••••"
                   required autofocus>

            <button class="btn btn-primary w-100" id="submitBtn">Sahkan</button>
        </form>

        <div id="expiredMsg">Kod telah tamat tempoh.</div>

        <div class="resend-link">
            <a href="indexphp" class="btn btn-sm btn-secondary w-100">Cuba Log Masuk Semula</a>
        </div>

    </div>
</div>

<script>
    let remaining = <?= $remaining ?>;

    function updateTimer() {
        if (remaining <= 0) {
            document.getElementById("countdown").innerHTML = "00:00";
            document.getElementById("expiredMsg").style.display = "block";
            document.getElementById("submitBtn").disabled = true;
            document.getElementById("codeInput").disabled = true;
            document.querySelector(".resend-link").style.display = "block";
            return;
        }

        let minutes = Math.floor(remaining / 60);
        let seconds = remaining % 60;

        document.getElementById("countdown").innerHTML =
            minutes.toString().padStart(2, '0') + ":" +
            seconds.toString().padStart(2, '0');

        remaining--;
        setTimeout(updateTimer, 1000);
    }

    updateTimer();
</script>

</body>
</html>
