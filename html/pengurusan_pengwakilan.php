<?php
session_start();
require 'include/protected.php';
require 'config/db.php';
require 'functions/functions.php';

$conn = getDbConnection();
$user_id = (int)($_SESSION['user_id'] ?? 0);

if (!hasModuleAccess(1)) {
    $_SESSION['error'] = 'Akses ditolak. Hanya admin dibenarkan mengurus pengwakilan.';
    header('Location: dashboard.php');
    exit;
}

$directors = [];
$directorSql = "
    SELECT u.id, u.name, u.email, u.bahagian, b.nama AS bahagian_name
    FROM users u
    JOIN lookup_bahagian_pengguna b ON b.id = u.bahagian
    WHERE u.Pengarah_role = 'YES'
    ORDER BY b.nama ASC, u.name ASC
";
if ($directorResult = $conn->query($directorSql)) {
    $directors = $directorResult->fetch_all(MYSQLI_ASSOC);
}

$delegates = [];
$delegateSql = "
    SELECT u.id, u.name, u.email, u.bahagian, u.unit,
           b.nama AS bahagian_name, un.nama AS unit_name
    FROM users u
    JOIN lookup_bahagian_pengguna b ON b.id = u.bahagian
    LEFT JOIN lookup_unit_pengguna un ON un.id = u.unit
    WHERE u.Ketua_Unit_role = 'YES'
    ORDER BY b.nama ASC, un.nama ASC, u.name ASC
";
if ($delegateResult = $conn->query($delegateSql)) {
    $delegates = $delegateResult->fetch_all(MYSQLI_ASSOC);
}

$delegationRows = [];
$delegationSql = "
    SELECT rd.id, rd.status, rd.created_at, rd.revoked_at, rd.notes,
           d.name AS director_name, d.email AS director_email,
           g.name AS delegate_name, g.email AS delegate_email,
           b.nama AS bahagian_name, un.nama AS unit_name,
           creator.name AS created_by_name, revoker.name AS revoked_by_name
    FROM role_delegations rd
    JOIN users d ON d.id = rd.director_user_id
    JOIN users g ON g.id = rd.delegate_user_id
    JOIN lookup_bahagian_pengguna b ON b.id = rd.bahagian_id
    LEFT JOIN lookup_unit_pengguna un ON un.id = g.unit
    JOIN users creator ON creator.id = rd.created_by
    LEFT JOIN users revoker ON revoker.id = rd.revoked_by
    WHERE rd.delegated_role = 'PENGARAH'
    ORDER BY CASE WHEN rd.status = 'ACTIVE' THEN 0 ELSE 1 END, rd.created_at DESC
";
if ($delegationResult = $conn->query($delegationSql)) {
    $delegationRows = $delegationResult->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Pengurusan Pengwakilan</title>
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
    <link rel="stylesheet" href="assets/vendor/datatables.net-bs4/css/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="assets/css/common/main.bundle.css">
    <link rel="stylesheet" href="assets/css/layouts/horizontal/core/main.css">
    <link rel="stylesheet" href="assets/css/layouts/horizontal/menu-type/auto-hide.css">
    <link rel="stylesheet" href="assets/css/layouts/horizontal/themes/theme-j.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .btn-primary {
            background-color: #4793AF !important;
            color: white !important;
            border: none !important;
        }
        .btn-primary:hover {
            background-color: #C4D9FF !important;
            color: white !important;
        }
        .status-chip {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        .status-revoked {
            background: #f8d7da;
            color: #721c24;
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
            <section class="page-content">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header">
                        <h1 class="mb-0">Pengurusan Pengwakilan</h1>
                    </div>
                    <div class="card-body">
                        <p class="mb-4">Admin boleh melantik Ketua Unit dari bahagian yang sama sebagai pengganti sementara bagi peranan khas Pengarah. Sistem akan menambah role <strong>Pengesah</strong> dan <strong>Pelulus</strong> untuk modul 4, 5, 6 dan 7 jika masih belum wujud.</p>

                        <form action="proses/proses_pengurusan_pengwakilan.php" method="POST" id="delegationForm">
                            <input type="hidden" name="action" value="assign">
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="director_id">Pengarah</label>
                                    <select name="director_id" id="director_id" class="form-control" required>
                                        <option value=""></option>
                                        <?php foreach ($directors as $director): ?>
                                            <option value="<?= (int)$director['id']; ?>" data-bahagian="<?= (int)$director['bahagian']; ?>">
                                                <?= htmlspecialchars($director['name'] . ' - ' . $director['bahagian_name'], ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="delegate_id">Ketua Unit Pengganti</label>
                                    <select name="delegate_id" id="delegate_id" class="form-control" required disabled>
                                        <option value=""></option>
                                        <?php foreach ($delegates as $delegate): ?>
                                            <option value="<?= (int)$delegate['id']; ?>" data-bahagian="<?= (int)$delegate['bahagian']; ?>">
                                                <?= htmlspecialchars($delegate['name'] . ' - ' . $delegate['unit_name'] . ' (' . $delegate['bahagian_name'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="notes">Catatan</label>
                                    <textarea name="notes" id="notes" class="form-control" rows="1" placeholder="Catatan ringkas (jika perlu)"></textarea>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-user-shield mr-1"></i>Lantik Pengganti
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="mb-0">Senarai Pengwakilan</h2>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="delegationTable" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Pengarah</th>
                                        <th>Ketua Unit Pengganti</th>
                                        <th>Bahagian</th>
                                        <th>Tarikh Lantik</th>
                                        <th>Status</th>
                                        <th>Catatan</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($delegationRows as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['director_name'], ENT_QUOTES, 'UTF-8'); ?><br><small><?= htmlspecialchars($row['director_email'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                            <td><?= htmlspecialchars($row['delegate_name'], ENT_QUOTES, 'UTF-8'); ?><br><small><?= htmlspecialchars(($row['unit_name'] ?? '-') . ' | ' . $row['delegate_email'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                            <td><?= htmlspecialchars($row['bahagian_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <?= htmlspecialchars(date('d-m-Y H:i', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8'); ?><br>
                                                <small>oleh <?= htmlspecialchars($row['created_by_name'], ENT_QUOTES, 'UTF-8'); ?></small>
                                            </td>
                                            <td>
                                                <?php if ($row['status'] === 'ACTIVE'): ?>
                                                    <span class="status-chip status-active">AKTIF</span>
                                                <?php else: ?>
                                                    <span class="status-chip status-revoked">DITARIK BALIK</span><br>
                                                    <small><?= htmlspecialchars(($row['revoked_at'] ? date('d-m-Y H:i', strtotime($row['revoked_at'])) : '-') . ' | ' . ($row['revoked_by_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['notes'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <?php if ($row['status'] === 'ACTIVE'): ?>
                                                    <form action="proses/proses_pengurusan_pengwakilan.php" method="POST" onsubmit="return confirm('Tarik balik pengwakilan ini?');">
                                                        <input type="hidden" name="action" value="revoke">
                                                        <input type="hidden" name="delegation_id" value="<?= (int)$row['id']; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            <i class="fas fa-user-times mr-1"></i>Tarik Balik
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted">Tiada tindakan</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<script src="assets/vendor/jquery/dist/jquery.min.js"></script>
<script src="assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/datatables.net/js/jquery.dataTables.js"></script>
<script src="assets/vendor/datatables.net-bs4/js/dataTables.bootstrap4.js"></script>
<script src="assets/js/global/app.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const directorSelect = document.getElementById("director_id");
    const delegateSelect = document.getElementById("delegate_id");

    function filterDelegates() {
        const selectedDirector = directorSelect.options[directorSelect.selectedIndex];
        const bahagian = selectedDirector ? selectedDirector.getAttribute("data-bahagian") : "";
        let visibleCount = 0;

        Array.from(delegateSelect.options).forEach((option, index) => {
            if (index === 0) {
                option.hidden = false;
                return;
            }

            const sameBahagian = option.getAttribute("data-bahagian") === bahagian;
            option.hidden = !sameBahagian;
            if (!sameBahagian && option.selected) {
                delegateSelect.value = "";
            }
            if (sameBahagian) {
                visibleCount += 1;
            }
        });

        delegateSelect.disabled = !bahagian || visibleCount === 0;
    }

    directorSelect.addEventListener("change", filterDelegates);
    filterDelegates();

    $("#delegationTable").DataTable({
        pageLength: 10,
        ordering: false
    });
});
</script>
</body>
</html>
