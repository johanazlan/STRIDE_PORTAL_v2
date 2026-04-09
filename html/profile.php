<?php
session_start();

require 'include/protected.php';
require 'config/db.php';
require 'functions/functions.php';
require 'functions/email.php';
require 'include/account_helpers.php';

$conn = getDbConnection();
$csrfToken = generateCSRFToken();
$userId = (int)($_SESSION['user_id'] ?? 0);
$accountColumns = getUserAccountColumns($conn);
$hasAvatarColumn = in_array('avatar_path', $accountColumns, true);
$hasPasswordChangedAtColumn = in_array('password_changed_at', $accountColumns, true);
$user = fetchUserAccount($conn, $userId);

if (!$user) {
    http_response_code(404);
    exit('Pengguna tidak dijumpai.');
}

setUserSessionProfile($user);

$avatarUrl = getAvatarUrl($user['avatar_path'] ?? null);
$specialRoles = [];
if (($user['OSC_role'] ?? 'NO') === 'YES') {
    $specialRoles[] = 'OSC';
}
if (($user['BPSPT_role'] ?? 'NO') === 'YES') {
    $specialRoles[] = 'BPSPT';
}
if (($user['PA_role'] ?? 'NO') === 'YES') {
    $specialRoles[] = 'PA';
}
if (($user['Pengarah_role'] ?? 'NO') === 'YES') {
    $specialRoles[] = 'Pengarah';
}
if (($user['Ketua_Unit_role'] ?? 'NO') === 'YES') {
    $specialRoles[] = 'Ketua Unit';
}

$moduleRoles = [];
$stmtRoles = $conn->prepare("
    SELECT m.name AS module_name, r.name AS role_name
    FROM user_module_roles umr
    JOIN modules m ON m.id = umr.module_id
    JOIN roles r ON r.id = umr.role_id
    WHERE umr.user_id = ?
    ORDER BY m.id ASC
");
$stmtRoles->bind_param("i", $userId);
$stmtRoles->execute();
$resultRoles = $stmtRoles->get_result();
while ($rowRole = $resultRoles->fetch_assoc()) {
    $moduleRoles[] = $rowRole;
}
$stmtRoles->close();

$profileSuccess = $_SESSION['profile_success'] ?? null;
$profileError = $_SESSION['profile_error'] ?? null;
unset($_SESSION['profile_success'], $_SESSION['profile_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Profil Akaun</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/vendor/bootstrap.css">
    <link rel="stylesheet" href="assets/vendor/metismenu/dist/metisMenu.css">
    <link rel="stylesheet" href="assets/vendor/switchery-npm/index.css">
    <link rel="stylesheet" href="assets/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.css">
    <link rel="stylesheet" href="assets/css/icons/line-awesome.min.css">
    <link rel="stylesheet" href="assets/css/icons/simple-line-icons.css">
    <link rel="stylesheet" href="assets/css/icons/dripicons.min.css">
    <link rel="stylesheet" href="assets/css/icons/material-design-iconic-font.min.css">
    <link rel="stylesheet" href="assets/css/common/main.bundle.css">
    <link rel="stylesheet" href="assets/css/layouts/horizontal/core/main.css">
    <link rel="stylesheet" href="assets/css/layouts/horizontal/menu-type/auto-hide.css">
    <link rel="stylesheet" href="assets/css/layouts/horizontal/themes/theme-j.css">
    <style>
        .profile-shell {
            max-width: 1140px;
            margin: 0 auto;
        }
        .profile-hero {
            background: linear-gradient(135deg, #435ebe 0%, #6a7cf5 100%);
            border-radius: 22px;
            padding: 28px;
            color: #fff;
            box-shadow: 0 20px 45px rgba(67, 94, 190, 0.18);
        }
        .profile-avatar-lg {
            width: 96px;
            height: 96px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid rgba(255,255,255,0.35);
            background: #fff;
        }
        .profile-card {
            border: 0;
            border-radius: 18px;
            box-shadow: 0 12px 28px rgba(16, 24, 40, 0.08);
        }
        .profile-card .card-header {
            background: #f8f9ff;
            border-bottom: 1px solid #edf0f7;
            font-weight: 600;
        }
        .readonly-field {
            background: #f7f8fb;
        }
        .security-note {
            font-size: 13px;
            color: #5f6b7a;
        }
    </style>
</head>
<body class="layout-horizontal menu-auto-hide">
<div id="app">
    <div class="header-wrapper">
        <?php include 'include/header-top.php'; ?>
        <?php include 'include/header-bottom.php'; ?>
    </div>

    <div class="content-wrapper">
        <div class="content container">
            <div class="profile-shell py-4">
                <div class="profile-hero mb-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar pengguna" class="profile-avatar-lg mr-3">
                            <div>
                                <h2 class="mb-1"><?= htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <div><?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small><?= htmlspecialchars((string)$user['username'], ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                        </div>
                        <div class="mt-3 mt-md-0 text-md-right">
                            <div><strong>Bahagian:</strong> <?= htmlspecialchars((string)($user['bahagian_nama'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div><strong>Unit:</strong> <?= htmlspecialchars((string)($user['unit_nama'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                </div>

                <?php if ($profileSuccess): ?>
                    <div class="alert alert-success"><?= htmlspecialchars((string)$profileSuccess, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($profileError): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars((string)$profileError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-7 mb-4">
                        <div class="card profile-card">
                            <div class="card-header">Profil Pengguna</div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Nama Penuh</label>
                                        <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>ID Pengguna</label>
                                        <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars((string)$user['username'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Emel</label>
                                        <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Telefon</label>
                                        <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars((string)($user['telephone'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Bahagian</label>
                                        <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars((string)($user['bahagian_nama'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Unit</label>
                                        <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars((string)($user['unit_nama'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>" readonly>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label>Peranan Khas</label>
                                        <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($specialRoles ? implode(', ', $specialRoles) : 'Tiada', ENT_QUOTES, 'UTF-8') ?>" readonly>
                                    </div>
                                </div>

                                <label>Peranan Modul</label>
                                <div class="table-responsive">
                                    <table class="table table-sm table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th>Modul</th>
                                                <th>Peranan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($moduleRoles): ?>
                                                <?php foreach ($moduleRoles as $moduleRole): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars((string)$moduleRole['module_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td><?= htmlspecialchars((string)$moduleRole['role_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="2">Tiada peranan modul direkodkan.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5 mb-4" id="avatar-section">
                        <div class="card profile-card mb-4">
                            <div class="card-header">Avatar Akaun</div>
                            <div class="card-body text-center">
                                <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar semasa" class="profile-avatar-lg mb-3">
                                <?php if ($hasAvatarColumn): ?>
                                    <form action="proses/proses_profile.php" method="post" enctype="multipart/form-data">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="upload_avatar">
                                        <div class="form-group text-left">
                                            <label>Muat Naik Avatar Baru</label>
                                            <input type="file" name="avatar" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                                            <small class="form-text text-muted">Format dibenarkan: JPG, PNG, WEBP. Saiz maksimum 2MB.</small>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-block">Simpan Avatar</button>
                                    </form>
                                <?php else: ?>
                                    <div class="alert alert-warning text-left mb-0">
                                        Ciri avatar belum aktif. Tambah kolum <code>avatar_path</code> pada jadual <code>users</code> untuk menggunakannya.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card profile-card" id="security-section">
                            <div class="card-header">Keselamatan Akaun</div>
                            <div class="card-body">
                                <form action="proses/proses_profile.php" method="post" class="mb-4">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="change_password">
                                    <div class="form-group">
                                        <label>Katalaluan Semasa</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Katalaluan Baharu</label>
                                        <input type="password" name="new_password" class="form-control" required minlength="12">
                                    </div>
                                    <div class="form-group">
                                        <label>Sahkan Katalaluan Baharu</label>
                                        <input type="password" name="confirm_password" class="form-control" required minlength="12">
                                    </div>
                                    <p class="security-note">Gunakan sekurang-kurangnya 12 aksara dengan huruf besar, huruf kecil, nombor dan simbol khas.</p>
                                    <?php if (!$hasPasswordChangedAtColumn): ?>
                                        <p class="security-note">Nota: kolum audit <code>password_changed_at</code> belum wujud. Pertukaran katalaluan masih boleh dibuat, tetapi masa kemaskini tidak direkodkan.</p>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-primary btn-block">Tukar Katalaluan</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="assets/vendor/jquery/dist/jquery.min.js"></script>
<script src="assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/metismenu/dist/metisMenu.js"></script>
<script src="assets/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/global/app.js"></script>
</body>
</html>
