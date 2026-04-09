<?php
session_start();
require_once __DIR__ . '/app/db.php';
require 'app/classes/functions.php';

if (!isset($_SESSION['email'])) {
    header('Location: index.php');
    exit();
}

// VERIFY CSRF
$csrf_token = generateCSRFToken();

// VERIFY 2FA CODE
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input_code = $_POST['auth_code'];
    $token = $_POST['csrf_token'];


    if (!verifyCSRFToken($token)) {
        die("Invalid CSRF token");
    }

    if ($input_code == $_SESSION['2fa_code'] && time() < $_SESSION['2fa_expiry']) {

        $email = $_SESSION['email'];


        $conn = getDbConnection();


        $stmt = $conn->prepare("SELECT `id`, `Kod_Syarikat`, `username`, `name`, `nric`, `email`, `category`, `subcategory`, `agency`, `alamat`, `poskod`, `daerah`, `negeri`, `telefon`, `faks` FROM `user` WHERE email = ?");

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['kod_syarikat'] = $user['Kod_Syarikat'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['nric'] = $user['nric'];
            $_SESSION['category'] = $user['category'];
            $_SESSION['subcategory'] = $user['subcategory'];
            $_SESSION['agency'] = $user['agency'];
            $_SESSION['alamat'] = $user['alamat'];
            $_SESSION['poskod'] = $user['poskod'];
            $_SESSION['daerah'] = $user['daerah'];
            $_SESSION['negeri'] = $user['negeri'];
            $_SESSION['telefon'] = $user['telefon'];
            $_SESSION['faks'] = $user['faks'];
            $_SESSION['last_login'] = $user['last_login'];
            $_SESSION['authenticated'] = true;


            unset($_SESSION['2fa_code'], $_SESSION['2fa_expiry']);


            session_regenerate_id(true);

            $stmt = $conn->prepare("UPDATE `user` SET `last_login` = NOW() WHERE email = ?");

            $stmt->bind_param("s", $email);
            $stmt->execute();
            header('Location: dashboard.php');
            exit();
        } else {
            $error_message = "User not found in the system.";
        }
        $stmt->close();
        $conn->close();
    } else {
        $error_message = "Kod telah tamat tempoh atau tidak sah.";
    }
}

// RESEND CODE ALERT
$resend_success_message = isset($_SESSION['resend_success']) ? $_SESSION['resend_success'] : '';
unset($_SESSION['resend_success']);

// COUNTDOWN
$remaining_time = isset($_SESSION['2fa_expiry']) ? $_SESSION['2fa_expiry'] - time() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<!-- [Head] start -->

<head>
    <title>ePIKM</title>
    <!-- [Meta] -->
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="ePIKM" />
    <meta content="ePIKM" name="author" />

    <!-- Favicon icon -->
    <link rel="shortcut icon" href="assets/images/logo-PIKM.png" type="image/x-icon" />
    <!-- [Google Font : Public Sans] icon -->
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- [Tabler Icons] https://tablericons.com -->
    <link rel="stylesheet" href="assets/fonts/tabler-icons.min.css">
    <!-- [Feather Icons] https://feathericons.com -->
    <link rel="stylesheet" href="assets/fonts/feather.css">
    <!-- [Font Awesome Icons] https://fontawesome.com/icons -->
    <link rel="stylesheet" href="assets/fonts/fontawesome.css">
    <!-- [Material Icons] https://fonts.google.com/icons -->
    <link rel="stylesheet" href="assets/fonts/material.css">
    <!-- [Template CSS Files] -->
    <link rel="stylesheet" href="assets/css/style.css" id="main-style-link">
    <link rel="stylesheet" href="assets/css/style-preset.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

</head>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="light" data-pc-sidebar-caption="true" data-pc-direction="ltr">
    <!-- [ Pre-loader ] start -->
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>
    <div class="auth-main v1">
        <div class="auth-wrapper">
            <div class="auth-form">
                <div class="card my-5">
                    <div class="card-body">
                        <div class="text-center">
                            <div class="row justify-content-center ">
                                <div class="col-3">
                                    <img src="assets/images/logo-PIKM.png" alt="images" class="img-fluid mb-3">
                                </div>
                            </div>
                            <h3 class="headline">
                                <span>Two-Factor Authentication</span>
                                <span class="words-wrapper">
                                    <br>
                                    <b>
                                        <font color="#ff00b4">Masukkan Kod</font>
                                    </b>
                                </span>
                            </h3>
                        </div>

                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger"><?php echo $error_message; ?></div>
                        <?php endif; ?>

                        <?php if (!empty($resend_success_message)): ?>
                            <div class="alert alert-success"><?php echo $resend_success_message; ?></div>
                        <?php endif; ?>

                        <form method="post" action="2fa.php">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <div class="form-group mb-3 clearfix">
                                <input type="text" name="auth_code" class="form-control" placeholder="Masukkan kod 2FA" required />
                            </div>
                            <div class="form-group clearfix">
                                <button type="submit" name="verify" class="btn btn-primary" style="width:100%;">
                                    Sahkan Kod 2FA
                                </button>
                            </div>
                        </form>
                        <br>
                        <p>Tidak menerima emel kod 2FA? <a href="backend/resend_2fa.php"><b>Klik untuk kirim semula.</b></a></p>
                        <p>Baki masa yang tinggal: <font color=red><span id="countdown"><?php echo $remaining_time; ?></span></font> saat.</p>

                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- External JS libraries -->
    <script src="assets/auth_assets/js/jquery-3.6.0.min.js"></script>
    <script src="assets/auth_assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/auth_assets/js/jquery.validate.min.js"></script>
    <script src="assets/auth_assets/js/app.js"></script>

    <!-- Countdown Timer Script -->
    <script>
        // Countdown timer script
        var timeLeft = <?php echo $remaining_time; ?>;
        var countdownElement = document.getElementById('countdown');

        function updateCountdown() {
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                countdownElement.textContent = "Expired";
                alert("Tempoh pengesahan kod 2FA telah tamat. Sila login semula untuk dapatkan kod 2FA yang baru.");

                // Redirect to destroy_session.php to destroy any existing session and redirect to index.php
                window.location.href = 'logout.php';
            } else {
                countdownElement.textContent = timeLeft;
                timeLeft--;
            }
        }

        var timerInterval = setInterval(updateCountdown, 1000); // Update every second
    </script>
</body>

</html>