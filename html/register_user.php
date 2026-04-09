<?php
session_start();
require 'include/protected.php';
require 'config/db.php';

$conn = getDbConnection();
$multi_role_module_ids = [4, 5, 6, 7];

// Fetch Bahagian
$query_bahagian = "SELECT id, nama FROM lookup_bahagian_pengguna ORDER BY nama ASC";
$result_bahagian = $conn->query($query_bahagian);

// Fetch all modules
$query_modules = "SELECT * FROM modules WHERE status = '1' ORDER BY id ASC";
$result_modules = $conn->query($query_modules);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Daftar Pengguna</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <!-- Include your existing CSS -->
	<link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500" rel="stylesheet">
	<!-- ======================= GLOBAL VENDOR STYLES ========================-->
	<link rel="stylesheet" href="assets/css/vendor/bootstrap.css">
	<link rel="stylesheet" href="assets/vendor/metismenu/dist/metisMenu.css">
	<link rel="stylesheet" href="assets/vendor/switchery-npm/index.css">
	<link rel="stylesheet" href="assets/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.css">
	<!-- ======================= LINE AWESOME ICONS ===========================-->
	<link rel="stylesheet" href="assets/css/icons/line-awesome.min.css">
	<link rel="stylesheet" href="assets/css/icons/simple-line-icons.css">
	<!-- ======================= DRIP ICONS ===================================-->
	<link rel="stylesheet" href="assets/css/icons/dripicons.min.css">
	<!-- ======================= MATERIAL DESIGN ICONIC FONTS =================-->
	<link rel="stylesheet" href="assets/css/icons/material-design-iconic-font.min.css">
	<!-- ======================= PAGE VENDOR STYLES ===========================-->
	<link rel="stylesheet" href="assets/vendor/datatables.net-bs4/css/dataTables.bootstrap4.css">
	<!-- ======================= GLOBAL COMMON STYLES ============================-->
	<link rel="stylesheet" href="assets/css/common/main.bundle.css">
	<!-- ======================= LAYOUT STYLES ===========================-->
	<link rel="stylesheet" href="assets/css/layouts/horizontal/core/main.css">
	<!-- ======================= MENU TYPE ===========================-->
	<link rel="stylesheet" href="assets/css/layouts/horizontal/menu-type/auto-hide.css">
	<!-- ======================= THEME COLOR STYLES ===========================-->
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
            <?php include 'include/header-top.html'; ?>
            <?php include 'include/header-bottom.html'; ?>
        </div>

        <div class="content-wrapper">
            <div class="content container">
                <section class="page-content container">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <h5 class="card-header"><b>📋 Borang Pendaftaran Pengguna</b></h5>
                                <div class="card-body">  
                                    
                              <form action="proses/proses_daftar_pengguna.php" method="POST" id="registerUserForm">


	<div class="alert alert-secondary alert-dismissible fade show" role="alert">
											<strong>Maklumat Pengguna</strong>
											
										</div>
										
    <div class="row">
        <div class="col-md-6">
            <label for="nric">ID Pengguna (Emel):</label>
<input type="text" name="nric" id="nric" class="form-control"  required>


        </div>
        <div class="col-md-6">
            <label for="name" >Nama Penuh:</label>
            <input type="text" name="name" id="name" class="form-control" required>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-6">
            <label for="email" >Emel Rasmi Jabatan:</label>
            <input type="email" name="email" id="email" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label for="telephone">Nombor Telefon:</label>
            <input type="text" name="telephone" id="telephone" class="form-control" required>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-6">
            <label for="bahagian">Bahagian:</label>
            <select name="bahagian" id="bahagian" class="form-control" required>
                <option value=""></option>
                <?php while ($row = $result_bahagian->fetch_assoc()) { ?>
                    <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nama']); ?></option>
                <?php } ?>
            </select>
        </div>

        <div class="col-md-6">
            <label for="unit">Unit:</label>
            <select name="unit" id="unit" class="form-control" required>
                <option value=""></option>
            </select>
        </div>
    </div>

 <br>
 <!-- Peranan Khas -->
<?php
// default untuk pengguna baru: Tiada
$peranan_khas_default = 'NONE';
?>
<div class="alert alert-secondary alert-dismissible fade show mt-3" role="alert">
  <strong>Peranan Khas (OSC / BPSPT / PA / Pengarah / Ketua Unit / Tiada)</strong>
  <div class="small">Pilih maksimum satu peranan khas. Jika tiada, biarkan “Tiada”.</div>
</div>

<div class="row mb-2">
  <div class="col-md-12">
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_none" value="NONE"
             <?= $peranan_khas_default === 'NONE' ? 'checked' : '' ?> required>
      <label class="form-check-label" for="rk_none">Tiada</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_osc" value="OSC">
      <label class="form-check-label" for="rk_osc">OSC</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_bpspt" value="BPSPT">
      <label class="form-check-label" for="rk_bpspt">BPSPT</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_pa" value="PA">
      <label class="form-check-label" for="rk_pa">PA</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_pengarah" value="PENGARAH">
      <label class="form-check-label" for="rk_pengarah">Pengarah</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="peranan_khas" id="rk_ketua_unit" value="KETUA_UNIT">
      <label class="form-check-label" for="rk_ketua_unit">Ketua Unit</label>
    </div>
  </div>
</div>

 <br>
   
	
	<div class="alert alert-secondary alert-dismissible fade show" role="alert">
											<strong>Pilihan Modul & Peranan</strong>
											
										</div>
										
										
    <div class="row">
        <div class="col-md-6">
            <?php
            $counter = 0;
            while ($module = $result_modules->fetch_assoc()) { 
                if ($counter == 6) { echo '</div><div class="col-md-6">'; } // Split after 5 modules
            ?>
                <div class="form-check">
                    <input type="checkbox"  class="module-checkbox form-check-input" name="modules[]" value="<?= $module['id']; ?>" data-module-id="<?= $module['id']; ?>">
                    <label class="form-check-label"><?= htmlspecialchars($module['name']); ?></label>
                </div>
                <div id="roles-<?= $module['id']; ?>" class="roles-container mt-2" style="margin-left: 20px; display: none;">
				<label><small><b><?= in_array((int) $module['id'], $multi_role_module_ids, true) ? 'Sila Pilih Peranan (boleh pilih lebih dari 1)' : 'Sila Pilih Peranan' ?></b></small></label>
				<?php
				//$rolesQuery = "SELECT * FROM roles WHERE module_id = " . $module['id'];
				$rolesQuery = "SELECT * FROM roles WHERE module_id = " . $module['id'] . " AND status = 1";
				$roles = $conn->query($rolesQuery);
				while ($role = $roles->fetch_assoc()) {
                    $inputType = in_array((int) $module['id'], $multi_role_module_ids, true) ? 'checkbox' : 'radio';
					echo '<div class="form-check">
							<input type="' . $inputType . '" class="form-check-input" name="roles[' . $module['id'] . '][]" value="' . $role['id'] . '">

							
							<label class="form-check-label">' . htmlspecialchars($role['name']) . '</label>
						  </div>';
				}
				?>
			</div>

            <?php $counter++; } ?>
        </div>
    </div>
	
	
	 <br>
	
		<div class="alert alert-secondary alert-dismissible fade show" role="alert">
		<strong>Unified User Management</strong>
		</div>
		
		<div class="row">
		
		<!--- eLIMS USER INTEGRATION -->
		<div class="col-md-4">
		<div class="alert alert-primary alert-dismissible fade show" role="alert">eLIMS</div>
		<div class="form-check">
        <input type="checkbox"  class="module-checkbox form-check-input" >
        <label class="form-check-label">Daftar Sebagai Pengguna</label>
        </div></div>
		
		
		<!--- RND USER INTEGRATION -->
		<div class="col-md-4">
		<div class="alert alert-primary alert-dismissible fade show" role="alert">Sistem RND</div>
		<div class="form-check">
        <input type="checkbox" class="module-checkbox form-check-input" id="checkbox_rnd" name="checkbox_rnd">
        <label class="form-check-label" for="checkbox_rnd">Daftar Sebagai Pengguna</label>
		</div>
		<br>
		<!-- Peranan Dropdown -->
		<div class="form-group mt-2">
        <label for="peranan_rnd">Sila Pilih Peranan</label>
        <select name="peranan_rnd" id="peranan_rnd" class="form-control">
            <option value=""></option>
            <option value="0">Team Member</option>
			<option value="1">Unit Kewangan</option>
			<option value="2">Ketua Unit</option>
			<option value="3">Pegawai Penyelidik</option>
			<option value="4">Ketua Projek</option>
        </select>
		</div></div>
		<script>
		document.addEventListener("DOMContentLoaded", function () {
        const checkbox = document.getElementById("checkbox_rnd");
        const perananSelect = document.getElementById("peranan_rnd");

        // Initial check
        toggleRequired(checkbox.checked);

        checkbox.addEventListener("change", function () {
            toggleRequired(this.checked);
        });

        function toggleRequired(isChecked) {
            if (isChecked) {
                perananSelect.setAttribute("required", "required");
            } else {
                perananSelect.removeAttribute("required");
                perananSelect.value = ""; // Optional: reset to default
            }
        }
		});
		</script>
		
		<!--- DMS USER INTEGRATION -->
		<div class="col-md-4">
		<div class="alert alert-primary alert-dismissible fade show" role="alert">Sistem DMS</div>
		<div class="form-check">
        <input type="checkbox" class="module-checkbox form-check-input" id="checkbox_dms" name="checkbox_dms">
        <label class="form-check-label" for="checkbox_dms">Daftar Sebagai Pengguna</label>
		</div>
		<br>
		<div class="form-group mt-2">
        <label for="peranan_dms">Sila Pilih Peranan</label>
        <select name="peranan_dms" id="peranan_dms" class="form-control">
			<option value=""></option>
			<option value="046e7487-4256-40b3-b66f-81f5b4ca9da8">Unit Senjata</option>
			<option value="3ea8a084-e5a7-4ddc-bc04-7998221069ee">Peng. Bhg. Tek. SABER</option>
			<option value="71061962-18d1-4452-8eb4-eb9dee59941c">Ketua Unit Senjata</option>
			<option value="71a3dbee-4d75-44f9-aaab-6d9eed68e3fe">Unit role</option>
			<option value="91c40951-2e12-42d1-b311-39372a655c03">Pengarah Bahagian</option>
			<option value="afa48299-e795-4cdf-bc25-93b123552be8">Security</option>
			<option value="f8b6ace9-a625-4397-bdf8-f34060dbd8e4">Super Admin</option>
			<option value="ff635a8f-4bb3-4d70-a3ed-c7749030696c">Employee</option>
		</select>

		</div></div>
		<script>
		document.addEventListener("DOMContentLoaded", function () {
        const checkbox = document.getElementById("checkbox_dms");
        const perananSelect = document.getElementById("peranan_dms");

        // Initial state
        toggleRequired(checkbox.checked);

        checkbox.addEventListener("change", function () {
            toggleRequired(this.checked);
        });

        function toggleRequired(isChecked) {
            if (isChecked) {
                perananSelect.setAttribute("required", "required");
            } else {
                perananSelect.removeAttribute("required");
                perananSelect.value = ""; // Reset
            }
        }
		});
		</script>
		
		
		
		
		</div>

    <div class="mt-4">
        <button type="submit" class="btn btn-primary">📨 Daftar Pengguna</button>
        <button type="reset" class="btn btn-secondary">🗑 Ulang Semula</button>
    </div>
	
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
    const form = document.getElementById("registerUserForm");
    const nricField = document.getElementById("nric");
    const nameField = document.getElementById("name");
    const phoneField = document.getElementById("telephone");
    const nricError = document.getElementById("nric-error");

    // Auto uppercase name
    nameField.addEventListener("input", function () {
        this.value = this.value.toUpperCase();
    });

    // Auto format NRIC
    // nricField.addEventListener("input", function () {
        // this.value = this.value.replace(/\D/g, "");
        // nricError.style.display = (this.value.length !== 12) ? "block" : "none";
    // });

    // Auto format phone
    phoneField.addEventListener("input", function () {
        let value = this.value.replace(/\D/g, "");
        if (value.length > 3) value = value.slice(0, 3) + "-" + value.slice(3, 11);
        this.value = value.slice(0, 12);
    });

    // Handle module checkbox changes
// Handle module checkbox changes
document.querySelectorAll("input[name='modules[]']").forEach(cb => {
    cb.addEventListener("change", function () {
        const moduleId = this.dataset.moduleId;
        const roleContainer = document.getElementById("roles-" + moduleId);
        const roleInputs = roleContainer.querySelectorAll("input[type='radio'], input[type='checkbox']");

        if (this.checked) {
            roleContainer.style.display = "block";
            roleInputs.forEach(r => {
                r.disabled = false;
            });
        } else {
            roleContainer.style.display = "none";
            roleInputs.forEach(r => {
                r.disabled = true;
                r.checked = false;
            });
        }
    });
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

    // Form Submit Validation
// Form Submit Validation
form.addEventListener("submit", function (e) {
    const selectedModules = Array.from(document.querySelectorAll("input[name='modules[]']:checked"));

    if (selectedModules.length === 0) {
        alert("⚠ Sila pilih sekurang-kurangnya satu modul.");
        e.preventDefault();
        return;
    }

    for (let cb of selectedModules) {
        const moduleId = cb.dataset.moduleId;
        const roleInputs = document.querySelectorAll(`#roles-${moduleId} input[type='radio']:not(:disabled), #roles-${moduleId} input[type='checkbox']:not(:disabled)`);
        const oneChecked = Array.from(roleInputs).some(r => r.checked);
        if (!oneChecked) {
            alert(`⚠ Sila pilih satu peranan bagi modul ID ${moduleId}.`);
            e.preventDefault();
            return;
        }
    }
});


});
</script>


</body>
</html>
