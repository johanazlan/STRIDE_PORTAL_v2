<?php
session_start();
require_once 'config/db.php';
require_once 'functions/functions.php';
require_once 'functions/email.php';

function generateTempPassword($length = 12): string
{
    $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lowercase = 'abcdefghijklmnopqrstuvwxyz';
    $digits = '0123456789';
    $special = '!@#$%^&*()_+';
    $combined = $uppercase . $lowercase . $digits . $special;

    $password = $uppercase[random_int(0, strlen($uppercase) - 1)]
        . $lowercase[random_int(0, strlen($lowercase) - 1)]
        . $digits[random_int(0, strlen($digits) - 1)]
        . $special[random_int(0, strlen($special) - 1)];

    for ($i = 4; $i < $length; $i++) {
        $password .= $combined[random_int(0, strlen($combined) - 1)];
    }

    return str_shuffle($password);
}

function syncPasswordToExternal(string $hashedPassword, string $email, string $username, string $registerRnd, string $registerDms): void
{
    if ($registerRnd === 'YES') {
        $pmo = new mysqli('localhost', 'admin', 'AmcorpQuasoft2024!', 'pmo');
        if (!$pmo->connect_error) {
            $stmt = $pmo->prepare("UPDATE rise_users SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $hashedPassword, $email);
            $stmt->execute();
            $stmt->close();
            $pmo->close();
        }
    }

    if ($registerDms === 'YES') {
        $qdms = new mysqli('localhost', 'admin', 'AmcorpQuasoft2024!', 'qdms');
        if (!$qdms->connect_error) {
            $stmt = $qdms->prepare("UPDATE users SET password = ? WHERE userName = ?");
            $stmt->bind_param("ss", $hashedPassword, $username);
            $stmt->execute();
            $stmt->close();
            $qdms->close();
        }
    }
}

function ensurePasswordResetTable(mysqli $conn): void
{
    $sql = "CREATE TABLE IF NOT EXISTS password_reset_tokens (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME DEFAULT NULL,
                requested_ip VARCHAR(45) DEFAULT NULL,
                user_agent VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_token_hash (token_hash),
                KEY idx_user_active (user_id, used_at, expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    $conn->query($sql);
}

function getValidResetRecord(mysqli $conn, string $tokenHash): ?array
{
    $nowMalaysia = (new DateTime('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d H:i:s');

    $sql = "SELECT prt.id AS token_id, prt.user_id, u.username, u.name, u.email, u.register_rnd, u.register_dms
            FROM password_reset_tokens prt
            JOIN users u ON u.id = prt.user_id
            WHERE prt.token_hash = ?
              AND prt.used_at IS NULL
              AND prt.expires_at > ?
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $tokenHash, $nowMalaysia);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

$conn = getDbConnection();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));

// Keep existing admin flow (?id=123) for user management screen.
if ($id > 0 && $token === '') {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$user) {
        die("Pengguna tidak dijumpai.");
    }

    $email = (string)$user['email'];
    $name = (string)$user['name'];
    $username = (string)$user['username'];
    $registerRnd = (string)$user['register_rnd'];
    $registerDms = (string)$user['register_dms'];

    $newPassword = generateTempPassword();
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashedPassword, $id);
    $stmt->execute();
    $stmt->close();

    syncPasswordToExternal($hashedPassword, $email, $username, $registerRnd, $registerDms);

    $subject = "[eSMMB] Katalaluan Baharu Akaun Anda";
    $nameEscaped = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $emailEscaped = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $passwordEscaped = htmlspecialchars($newPassword, ENT_QUOTES, 'UTF-8');
    $bodyHtml = "
        <p>Assalamualaikum dan Salam Sejahtera {$nameEscaped},</p>
        <p>Katalaluan anda telah dijana semula. Berikut adalah katalaluan baharu anda:</p>
        <ul>
            <li><strong>Username (Email):</strong> {$emailEscaped}</li>
            <li><strong>Kata Laluan Baharu:</strong> {$passwordEscaped}</li>
        </ul>
        <p>Sila log masuk dan tukar katalaluan anda secepat mungkin.</p>
    ";
    send_email($email, $subject, $bodyHtml, 'Reset Katalaluan');

    echo "<script>alert('Katalaluan baharu telah dihantar ke emel pengguna.');window.location.href='pengurusan_pengguna.php';</script>";
    exit;
}

// ensurePasswordResetTable($conn);
$csrfToken = generateCSRFToken();
$errorMessage = '';
$successMessage = '';
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$record = $tokenHash !== '' ? getValidResetRecord($conn, $tokenHash) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token !== '') {
    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errorMessage = 'Sesi tidak sah. Sila cuba lagi.';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($record === null) {
            $errorMessage = 'Pautan tetapan semula tidak sah atau telah tamat tempoh.';
        } elseif (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[^A-Za-z0-9]).{12,}$/', $password)) {
            $errorMessage = 'Kata laluan mesti sekurang-kurangnya 12 aksara dan mengandungi huruf besar, huruf kecil serta simbol khas.';
        } elseif ($password !== $confirmPassword) {
            $errorMessage = 'Pengesahan kata laluan tidak sepadan.';
        } else {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $userId = (int)$record['user_id'];
            $tokenId = (int)$record['token_id'];

            $conn->begin_transaction();
            try {
                $u = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $u->bind_param("si", $newHash, $userId);
                $u->execute();
                $u->close();

                $used = $conn->prepare("UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?");
                $used->bind_param("i", $tokenId);
                $used->execute();
                $used->close();

                $expireOthers = $conn->prepare("UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL");
                $expireOthers->bind_param("i", $userId);
                $expireOthers->execute();
                $expireOthers->close();

                $conn->commit();

                syncPasswordToExternal(
                    $newHash,
                    (string)$record['email'],
                    (string)$record['username'],
                    (string)$record['register_rnd'],
                    (string)$record['register_dms']
                );

                $successMessage = 'Kata laluan anda telah berjaya dikemaskini. Sila log masuk semula.';
            } catch (Throwable $e) {
                $conn->rollback();
                $errorMessage = 'Proses kemaskini kata laluan gagal. Sila cuba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zxx">
<head>
    <title>Portal eSMMB</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="assets_auth/css/bootstrap.min.css">
    <link type="text/css" rel="stylesheet" href="assets_auth/fonts/font-awesome/css/font-awesome.min.css">
    <link type="text/css" rel="stylesheet" href="assets_auth/fonts/flaticon/font/flaticon.css">
    <link rel="shortcut icon" href="assets_auth/jata.jpg" type="image/x-icon" />
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@70;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link type="text/css" rel="stylesheet" href="assets_auth/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .password-meter {
            height: 8px;
            border-radius: 8px;
            background: #e9ecef;
            overflow: hidden;
            margin-top: 8px;
        }
        .password-meter-fill {
            height: 100%;
            width: 0%;
            transition: width 0.2s ease, background-color 0.2s ease;
        }
        .password-hint {
            font-size: 12px;
            margin-top: 6px;
        }
        .toggle-password-btn {
            min-width: 90px;
        }
        .password-input-wrap {
            position: relative;
            width: 100%;
            overflow: hidden;
        }
        .password-input-wrap .form-control {
            padding-right: 46px !important;
        }
        .toggle-password-icon {
            position: absolute !important;
            right: 14px !important;
            left: auto !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            cursor: pointer;
            color: #6c757d;
            font-size: 18px;
            line-height: 1;
            user-select: none;
            z-index: 5;
        }
        .toggle-password-icon:hover {
            color: #343a40;
        }
    </style>
</head>
<body id="top">
    <div class="page_loader"></div>
    <div class="login-26">
        <div id="particles-js"></div>
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12">
                    <div class="form-section">
                        <div class="logo">
                            <a href=""><img src="assets_auth/jata.jpg" alt="logo" height="100px"></a>
                        </div>
                        <div class="main-title">
                            <h3 class="headline">
                                <span>Tetapan Semula</span>
                                <span class="words-wrapper">
                                    <b class="visible">Kata Laluan</b>
                                    <b class="blue">Kata Laluan</b>
                                </span>
                            </h3>
                        </div>

                        <?php if ($record === null): ?>
                            <div class="alert alert-danger">Pautan tetapan semula tidak sah atau telah tamat tempoh.</div>
                            <p><a href="forgot_password.php" class="thembo">Mohon pautan baharu</a></p>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="form-group clearfix">
                                    <div class="password-input-wrap">
                                        <input id="new_password" name="password" type="password" class="form-control" placeholder="Kata Laluan Baharu" required minlength="12" pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[^A-Za-z0-9]).{12,}" title="Minimum 12 aksara, mesti ada huruf besar, huruf kecil dan simbol khas.">
                                        <span class="fa fa-eye toggle-password-icon" data-target="new_password" aria-label="Show/Hide password"></span>
                                    </div>
                                    <div class="password-meter">
                                        <div id="passwordMeterFill" class="password-meter-fill"></div>
                                    </div>
                                    <small id="passwordStrengthText" class="password-hint text-muted">Kekuatan kata laluan: -</small>
                                </div>
                                <div class="form-group clearfix">
                                    <div class="password-input-wrap">
                                        <input id="confirm_password" name="confirm_password" type="password" class="form-control" placeholder="Sahkan Kata Laluan Baharu" required minlength="12" pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[^A-Za-z0-9]).{12,}" title="Minimum 12 aksara, mesti ada huruf besar, huruf kecil dan simbol khas.">
                                        <span class="fa fa-eye toggle-password-icon" data-target="confirm_password" aria-label="Show/Hide password"></span>
                                    </div>
                                </div>
                                <div class="form-group clearfix">
                                    <small>Minimum 12 aksara, mesti ada huruf besar, huruf kecil dan simbol khas.</small>
                                </div>
                                <div class="form-group mb-0">
                                    <button type="submit" class="btn btn-lg btn-primary btn-theme">Simpan Kata Laluan Baharu</button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <p><br><a href="index.php" class="thembo">Kembali ke halaman utama</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets_auth/js/jquery-3.6.0.min.js"></script>
    <script src="assets_auth/js/bootstrap.bundle.min.js"></script>
    <script src="assets_auth/js/jquery.validate.min.js"></script>
    <script src="assets_auth/js/app.js"></script>
    <script>
        (function () {
            const newPasswordEl = document.getElementById('new_password');
            const meterFillEl = document.getElementById('passwordMeterFill');
            const strengthTextEl = document.getElementById('passwordStrengthText');
            const toggleIcons = document.querySelectorAll('.toggle-password-icon');

            function calcStrength(password) {
                let score = 0;
                if (password.length >= 12) score++;
                if (/[A-Z]/.test(password)) score++;
                if (/[a-z]/.test(password)) score++;
                if (/[^A-Za-z0-9]/.test(password)) score++;
                if (/[0-9]/.test(password)) score++; // bonus
                return score;
            }

            function renderStrength(password) {
                if (!meterFillEl || !strengthTextEl) return;
                const score = calcStrength(password);
                let width = 0;
                let label = 'Weak';
                let color = '#dc3545';

                if (score <= 1) {
                    width = 20;
                    label = 'Weak';
                    color = '#dc3545';
                } else if (score <= 3) {
                    width = 60;
                    label = 'Medium';
                    color = '#ffc107';
                } else {
                    width = 100;
                    label = 'Strong';
                    color = '#198754';
                }

                meterFillEl.style.width = width + '%';
                meterFillEl.style.backgroundColor = color;
                strengthTextEl.textContent = 'Kekuatan kata laluan: ' + label;
                strengthTextEl.className = 'password-hint ' + (label === 'Strong' ? 'text-success' : (label === 'Medium' ? 'text-warning' : 'text-danger'));
            }

            if (newPasswordEl) {
                newPasswordEl.addEventListener('input', function () {
                    renderStrength(this.value || '');
                });
            }

            toggleIcons.forEach(function (icon) {
                icon.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-target');
                    const targetInput = document.getElementById(targetId);
                    if (!targetInput) return;
                    if (targetInput.type === 'password') {
                        targetInput.type = 'text';
                        this.classList.remove('fa-eye');
                        this.classList.add('fa-eye-slash');
                    } else {
                        targetInput.type = 'password';
                        this.classList.remove('fa-eye-slash');
                        this.classList.add('fa-eye');
                    }
                });
            });
        })();
    </script>

    <?php if ($errorMessage !== ''): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Ralat',
                text: <?php echo json_encode($errorMessage); ?>
            });
        </script>
    <?php endif; ?>

    <?php if ($successMessage !== ''): ?>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berjaya',
                text: <?php echo json_encode($successMessage); ?>,
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = 'index.php';
            });
        </script>
    <?php endif; ?>
</body>
</html>
