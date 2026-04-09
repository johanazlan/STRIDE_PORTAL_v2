<?php
session_start();
require 'include/protected.php';
require 'config/db.php';

$conn = getDbConnection();
$multi_role_module_ids = [4, 5, 6, 7];

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("User ID tidak sah.");
}

$user_id = intval($_GET['id']);

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Pengguna tidak dijumpai.");
}

// Fetch user's selected modules and roles
$user_modules = [];
$user_roles = [];

$result = $conn->query("SELECT module_id, role_id FROM user_module_roles WHERE user_id = $user_id");
while ($row = $result->fetch_assoc()) {
    $user_modules[] = $row['module_id'];
    $user_roles[$row['module_id']][] = $row['role_id'];
}

// Fetch lookup bahagian and unit
$bahagian_result = $conn->query("SELECT id, nama FROM lookup_bahagian_pengguna ORDER BY nama ASC");
$unit_result = $conn->query("SELECT id, nama, id_bahagian FROM lookup_unit_pengguna ORDER BY nama ASC");

// Fetch all modules
$modules_result = $conn->query("SELECT * FROM modules WHERE status = '1'  ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Kemaskini Pengguna</title>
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
            <section class="page-content container">
							<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
<?php endif; ?>
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <h5 class="card-header"><b>✏️ Kemaskini Maklumat Pengguna</b></h5>
                            <div class="card-body">
                                <form action="proses/proses_edit_user.php" method="POST" id="editUserForm">
                                    <input type="hidden" name="user_id" value="<?= $user_id; ?>">

                                    <div class="alert alert-secondary fade show clearfix ">
                                        <strong>Maklumat Pengguna</strong>
		<a href="pengurusan_pengguna.php" class="btn btn-sm btn-warning float-right">
        <i class="fas fa-arrow-left text-black"></i> <font color=black>Kembali Ke Senarai</font>
		</a>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <label for="nric">ID Pengguna (Emel):</label>
                                            <input type="text" name="nric" id="nric" class="form-control" value="<?= $user['username']; ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="name">Nama Penuh:</label>
                                            <input type="text" name="name" id="name" class="form-control" value="<?= $user['name']; ?>" required>
                                        </div>
                                    </div>

                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <label for="email">Emel Rasmi Jabatan:</label>
                                            <input type="email" name="email" id="email" class="form-control" value="<?= $user['email']; ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="telephone">Nombor Telefon:</label>
                                            <input type="text" name="telephone" id="telephone" class="form-control" value="<?= $user['telephone']; ?>" required>
                                        </div>
                                    </div>

                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <label for="bahagian">Bahagian:</label>
                                            <select name="bahagian" id="bahagian" class="form-control" required>
                                                <option value=""></option>
                                                <?php while ($b = $bahagian_result->fetch_assoc()) { ?>
                                                    <option value="<?= $b['id']; ?>" <?= $user['bahagian'] == $b['id'] ? 'selected' : '' ?>><?= $b['nama']; ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="unit">Unit:</label>
                                            <select name="unit" id="unit" class="form-control" required>
                                                <option value=""></option>
                                                <?php while ($u = $unit_result->fetch_assoc()) { ?>
                                                    <option value="<?= $u['id']; ?>" <?= $user['unit'] == $u['id'] ? 'selected' : '' ?>><?= $u['nama']; ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>

                                    <br>
									
									<?php
// Nilai sedia ada dari DB → tentukan pilihan radio
$peranan_khas = 'NONE';
if (($user['OSC_role'] ?? 'NO') === 'YES') {
    $peranan_khas = 'OSC';
} elseif (($user['BPSPT_role'] ?? 'NO') === 'YES') {
    $peranan_khas = 'BPSPT';
} elseif (($user['PA_role'] ?? 'NO') === 'YES') {
    $peranan_khas = 'PA';
} elseif (($user['Pengarah_role'] ?? 'NO') === 'YES') {
    $peranan_khas = 'PENGARAH';
} elseif (($user['Ketua_Unit_role'] ?? 'NO') === 'YES') {
    $peranan_khas = 'KETUA_UNIT';
}
?>

<div class="alert alert-secondary mt-3">
  <strong>Peranan Khas (OSC / BPSPT / PA / Pengarah / Ketua Unit / Tiada)</strong>
  <div class="small">Pilih maksimum satu peranan khas. Jika tiada, pilih “Tiada”.</div>
</div>

<div class="row mb-2">
  <div class="col-md-12">
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_none" value="NONE"
             <?= $peranan_khas === 'NONE' ? 'checked' : '' ?> required>
      <label class="form-check-label" for="rk_none">Tiada</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_osc" value="OSC"
             <?= $peranan_khas === 'OSC' ? 'checked' : '' ?>>
      <label class="form-check-label" for="rk_osc">OSC</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_bspt" value="BPSPT" 
             <?= $peranan_khas === 'BPSPT' ? 'checked' : '' ?>>
      <label class="form-check-label" for="rk_bspt">BPSPT</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_pa" value="PA"
             <?= $peranan_khas === 'PA' ? 'checked' : '' ?>>
      <label class="form-check-label" for="rk_pa">PA</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_pengarah" value="PENGARAH"
             <?= $peranan_khas === 'PENGARAH' ? 'checked' : '' ?>>
      <label class="form-check-label" for="rk_pengarah">Pengarah</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_ketua_unit" value="KETUA_UNIT"
             <?= $peranan_khas === 'KETUA_UNIT' ? 'checked' : '' ?>>
      <label class="form-check-label" for="rk_ketua_unit">Ketua Unit</label>
    </div>
  </div>
</div>


									
									<br>

                                    <div class="alert alert-secondary">
                                        <strong>Pilihan Modul & Peranan</strong>
                                    </div>

                                    <div class="row">
								<?php
								$counter = 0;
								echo '<div class="col-md-6">';
								while ($module = $modules_result->fetch_assoc()) {
									if ($counter == 6) {
										echo '</div><div class="col-md-6">'; // Split after 5 modules
									}
								?>
									<div class="form-check">
										<input type="checkbox" class="form-check-input module-checkbox"
											   name="modules[]" value="<?= $module['id']; ?>"
											   data-module-id="<?= $module['id']; ?>"
											   <?= in_array($module['id'], $user_modules) ? 'checked' : '' ?>>
										<label class="form-check-label"><?= htmlspecialchars($module['name']); ?></label>
									</div>

									<?php
									$roles_query = "SELECT * FROM roles WHERE module_id = {$module['id']} AND status = 1";
									$roles_result = $conn->query($roles_query);
									?>
									<div id="roles-<?= $module['id']; ?>" class="roles-container mt-2" style="margin-left: 20px; <?= in_array($module['id'], $user_modules) ? '' : 'display:none;' ?>">
										<label><small><b><?= in_array((int) $module['id'], $multi_role_module_ids, true) ? 'Sila Pilih Peranan (boleh pilih lebih dari 1)' : 'Sila Pilih Peranan' ?></b></small></label>
										<?php while ($role = $roles_result->fetch_assoc()) { ?>
											<div class="form-check">
												<input type="<?= in_array((int) $module['id'], $multi_role_module_ids, true) ? 'checkbox' : 'radio' ?>" class="form-check-input"
													   name="roles[<?= $module['id']; ?>][]"
													   value="<?= $role['id']; ?>"
													   <?= (isset($user_roles[$module['id']]) && in_array($role['id'], $user_roles[$module['id']], true)) ? 'checked' : ''; ?>>
												<label class="form-check-label"><?= htmlspecialchars($role['name']); ?></label>
											</div>
										<?php } ?>
									</div>
								<?php
									$counter++;
								}
								echo '</div>'; // Close the last column
								?>
							</div>


                                    <br>
                                    <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
                                    <a href="pengurusan_pengguna.php" class="btn btn-secondary">🔙 Kembali</a>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<script src="assets/vendor/jquery/dist/jquery.min.js"></script>
<script src="assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("editUserForm");
    // Auto uppercase
    const nameField = document.getElementById("name");
    nameField.addEventListener("input", function () {
        this.value = this.value.toUpperCase();
    });

    // Auto format phone
    const phoneField = document.getElementById("telephone");
    phoneField.addEventListener("input", function () {
        let value = this.value.replace(/\D/g, "");
        if (value.length > 3) value = value.slice(0, 3) + "-" + value.slice(3, 11);
        this.value = value.slice(0, 12);
    });

    // Populate Unit List Based on Bahagian
    $("#bahagian").on("change", function () {
        var bahagian_id = $(this).val();
        if (bahagian_id) {
            $.ajax({
                url: "ajax/get_units.php",
                type: "POST",
                data: { bahagian_id: bahagian_id },
                success: function (response) {
                    $("#unit").html(response);
                }
            });
        } else {
            $("#unit").html('<option value="">-- Pilih Unit --</option>');
        }
    });

    // Show/hide role containers
    document.querySelectorAll(".module-checkbox").forEach(cb => {
        cb.addEventListener("change", function () {
            const moduleId = this.dataset.moduleId;
            const container = document.getElementById("roles-" + moduleId);
            const roleInputs = container.querySelectorAll("input[type='radio'], input[type='checkbox']");
            if (this.checked) {
                container.style.display = "block";
                roleInputs.forEach(r => r.disabled = false);
            } else {
                container.style.display = "none";
                roleInputs.forEach(r => {
                    r.disabled = true;
                    r.checked = false;
                });
            }
        });
    });

    form.addEventListener("submit", function (e) {
        const selectedModules = Array.from(document.querySelectorAll("input[name='modules[]']:checked"));

        for (let cb of selectedModules) {
            const moduleId = cb.dataset.moduleId;
            const roleInputs = document.querySelectorAll(`#roles-${moduleId} input[type='radio']:not(:disabled), #roles-${moduleId} input[type='checkbox']:not(:disabled)`);
            const oneChecked = Array.from(roleInputs).some(r => r.checked);

            if (!oneChecked) {
                alert(`Sila pilih sekurang-kurangnya satu peranan bagi modul ID ${moduleId}.`);
                e.preventDefault();
                return;
            }
        }
    });
});
</script>
</body>
</html>
