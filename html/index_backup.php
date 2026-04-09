<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'functions/functions.php'; // Include your functions file
require 'config/db.php';

$conn = getDbConnection();

if (isset($_SESSION['authenticated']) && $_SESSION['admin_permission'] == 0) {
    header('Location: dashboard.php');
    exit();
}


$csrf_token = generateCSRFToken();
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $token = $_POST['csrf_token'];

    if (!verifyCSRFToken($token)) {
        die("Invalid CSRF token");
    }

    $result = authenticateUser($conn, $username, $password);

    if ($result['success']) {
        $email = $result['email'];
        $_SESSION['2fa_code'] = rand(100000, 999999); // Generate a random 2FA code
        $_SESSION['2fa_expiry'] = time() + 300; // Code expires in 5 minutes
        $_SESSION['email'] = $email; // Store the email in session

        // Send the 2FA code to the user's email
        send2FACode($email, $_SESSION['2fa_code']);

        // Redirect to 2FA page
        header('Location: 2fa.php');
        exit();
    } else {
        $error_message = $result['message'];
    }
}
?>

<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'functions/functions.php';
require 'config/db.php';

// Jika sudah login (authenticated), redirect terus
if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
    header('Location: dashboard.php');
    exit();
}

// Jana token CSRF untuk AJAX login
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">

<head>


    <title>Portal eSMMB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8" />
    <!-- External CSS libraries -->
    <link type="text/css" rel="stylesheet" href="assets_auth/css/bootstrap.min.css" />
    <link type="text/css" rel="stylesheet" href="assets_auth/fonts/font-awesome/css/font-awesome.min.css" />
    <link type="text/css" rel="stylesheet" href="assets_auth/fonts/flaticon/font/flaticon.css" />

    <!-- Favicon icon -->
    <link rel="shortcut icon" href="assets_auth/jata.jpg" type="image/x-icon" />

    <!-- Google fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@70;400;500;600;700;800;900&display=swap" rel="stylesheet" />

    <!-- Custom Stylesheet -->
    <link type="text/css" rel="stylesheet" href="assets_auth/css/style.css" />
    <!-- [Font Awesome Icons] https://fontawesome.com/icons -->
    <link rel="stylesheet" href="assets_auth/fonts/fontawesome.css">
    <style>
        .form-group {
            position: relative;
        }

        .form-control {
            padding-right: 40px;

        }

        .field-icon {
            position: absolute;
            right: 10px;

            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #333;
        }
    </style>
</head>

<body id="top">
    <div class="page_loader"></div>

    <!-- Login 26 start -->
    <div class="login-26">
        <div id="particles-js"></div>
        <div class="container">
            <div class="row">
                <div class="col-lg-12 align-items-center">
                    <div class="form-section">
                        <div class="logo">
                            <a href="">
                                <img src="assets_auth/stride.jpg" alt="logo" height="100px"  />
                            </a>
                        </div>
                        <div class="main-title">
                            <h3 class="headline">
                                <span>Portal</span>
                                <span class="words-wrapper">
                                    <b class="visible">eSMMB</b>
                                    <b class="blue">eSMMB</b>
                                </span>
                            </h3>
                        </div>

                        <!-- Display error message below the form if present -->
                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger text-center"><?php echo $error_message; ?></div>
                        <?php endif; ?>

                        <form id="loginForm" action="process_login.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <div class="form-group clearfix">
                                <input name="username" type="text" class="form-control" placeholder="ID Pengguna" aria-label="ID Pengguna" required />
                            </div>
                            <div class="form-group clearfix" style="position: relative;">
                                <input name="password" type="password" id="floatingInput1" class="form-control" autocomplete="off" placeholder="Kata Laluan" aria-label="Password"   required/>
                                
								<span toggle="#floatingInput1" class="fa fa-fw fa-eye field-icon toggle-password form"></span>
                            </div>

                            

                            <div class="form-group mb-0 clearfix">
                                <button type="submit" name="login" class="btn btn-lg btn-primary btn-theme">
                                    Log Masuk
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Login 26 end -->

    <!-- External JS libraries -->
    <script src="assets_auth/js/jquery-3.6.0.min.js"></script>
    <script src="assets_auth/js/bootstrap.bundle.min.js"></script>
    <script src="assets_auth/js/jquery.validate.min.js"></script>
    <script src="assets_auth/js/app.js"></script>

    <script>
        $(document).ready(function() {
            $(".toggle-password").click(function() {
                $(this).toggleClass("fa-eye fa-eye-slash");
                var input = $($(this).attr("toggle"));
                if (input.attr("type") == "password") {
                    input.attr("type", "text");
                } else {
                    input.attr("type", "password");
                }
            });
        });
    </script>


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("loginForm").addEventListener("submit", function (e) {
        e.preventDefault(); // Prevent default form submission

        var formData = new FormData(this);

        fetch("process_login.php", {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === "success") {
                Swal.fire({
                    icon: "success",
                    title: "Berjaya!",
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = data.redirect; // Redirect after success
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Ralat!",
                    text: data.message
                });
            }
        })
        .catch(error => {
            console.error("Error:", error);
            Swal.fire({
                icon: "error",
                title: "Ralat!",
                text: "Terdapat masalah pada sistem. Sila cuba lagi."
            });
        });
    });
});
</script>



</body>

</html>