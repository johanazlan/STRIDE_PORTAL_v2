<?php 
session_start();
require_once 'functions/functions.php';
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="zxx">

<head>
    <title>Portal eSMMB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <!-- External CSS libraries -->
    <link type="text/css" rel="stylesheet" href="assets_auth/css/bootstrap.min.css">
    <link type="text/css" rel="stylesheet" href="assets_auth/fonts/font-awesome/css/font-awesome.min.css">
    <link type="text/css" rel="stylesheet" href="assets_auth/fonts/flaticon/font/flaticon.css">

    <!-- Favicon icon -->
    <link rel="shortcut icon" href="assets_auth/jata.jpg" type="image/x-icon" />

    <!-- Google fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@70;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Custom Stylesheet -->
    <link type="text/css" rel="stylesheet" href="assets_auth/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>

<body id="top">
    <div class="page_loader"></div>

    <!-- Login 26 start -->
    <div class="login-26">
        <div id="particles-js"></div>
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12">
                    <div class="form-section">
                        <div class="logo">
                            <a href="">
                                <img src="assets_auth/jata.jpg" alt="logo" height="100px">
                            </a>
                        </div>
                        <div class="main-title">
                            <h3 class="headline">
                                <span>Lupa</span>
                                <span class="words-wrapper">
                                    <b class="visible">Kata Laluan</b>
                                    <b class="blue">Kata Laluan</b>
                                </span>
                            </h3>
                        </div>
                        <form action="backend/forgot_password.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="form-group clearfix">
                                <input name="email" type="email" class="form-control" placeholder="Masukkan alamat emel anda" aria-label="Alamat emel" required>
                            </div>
                            <div class="form-group mb-0">
                                <button type="submit" class="btn btn-lg btn-primary btn-theme">Mohon Kata Laluan Baru</button>
                            </div>


                        </form>
                        <p><br><a href="index.php" class="thembo">Kembali ke halaman utama</a></p>

                        <?php if (isset($_SESSION['alert'])): ?>
                            <script>
                                Swal.fire({
                                    icon: '<?php echo $_SESSION['alert']['icon']; ?>',
                                    title: '<?php echo $_SESSION['alert']['title']; ?>',
                                    text: '<?php echo $_SESSION['alert']['text']; ?>'
                                });
                            </script>
                            <?php unset($_SESSION['alert']); ?>
                        <?php endif; ?>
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
    <!-- Custom JS Script -->

</body>

</html>
