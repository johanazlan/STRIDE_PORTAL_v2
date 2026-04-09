<?php

session_start();

include 'include/protected.php';
include 'functions/functions.php';

require 'config/db.php';
$conn = getDbConnection();



// Step 3: Default task count
// $total_tasks = 0;
$user_bahagian = $_SESSION['user_bahagian'];
$user_id = $_SESSION['user_id'];

// Step 1: Get the user's role_id for module 4
$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = 4");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row) {
    $role_id = $row['role_id'];

    // Step 2: Get id_tindakan from roles table
    $stmt = $conn->prepare("SELECT name FROM roles WHERE id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $role = $result->fetch_assoc();
    $stmt->close();

    if ($role && !empty($role['name'])) {
        $id_tindakan = $role['name'];

        // Step 3: Use id_tindakan and submitted_bahagian to count tasks
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM permohonan_ujian WHERE application_id = '1' AND id_tindakan = ?  AND ownership = ?");
        $stmt->bind_param("ss", $id_tindakan, $user_bahagian);
        $stmt->execute();
        $result = $stmt->get_result();
        $total_tasks_ujian_berbayar = $result->fetch_assoc()['total'];
        $stmt->close();
    } else {
        $total_tasks_ujian_berbayar = 0;
    }
} else {
    $total_tasks_ujian_berbayar = 0;
}



// Step 1: Get the user's role_id for module 5
$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row) {
    $role_id = $row['role_id'];

    // Step 2: Get id_tindakan from roles table
    $stmt = $conn->prepare("SELECT name FROM roles WHERE id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $role = $result->fetch_assoc();
    $stmt->close();

    if ($role && !empty($role['name'])) {
        $id_tindakan = $role['name'];

        // Step 3: Use id_tindakan and submitted_bahagian to count tasks
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM permohonan_ujian WHERE application_id = '2' AND id_tindakan = ?  AND ownership = ?");
        $stmt->bind_param("ss", $id_tindakan, $user_bahagian);
        $stmt->execute();
        $result = $stmt->get_result();
        $total_tasks_ujian_percuma = $result->fetch_assoc()['total'];
        $stmt->close();
    } else {
        $total_tasks_ujian_percuma = 0;
    }
} else {
    $total_tasks_ujian_percuma = 0;
}



// Step 1: Get the user's role_id for module 6
$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = 6");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row) {
    $role_id = $row['role_id'];

    // Step 2: Get id_tindakan from roles table
    $stmt = $conn->prepare("SELECT name FROM roles WHERE id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $role = $result->fetch_assoc();
    $stmt->close();

    if ($role && !empty($role['name'])) {
        $id_tindakan = $role['name'];

        // Step 3: Use id_tindakan and submitted_bahagian to count tasks
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM permohonan_ujian WHERE application_id = '3' AND id_tindakan = ?  AND ownership = ?");
        $stmt->bind_param("ss", $id_tindakan, $user_bahagian);
        $stmt->execute();
        $result = $stmt->get_result();
        $total_tasks_ujian_tender = $result->fetch_assoc()['total'];
        $stmt->close();
    } else {
        $total_tasks_ujian_tender = 0;
    }
} else {
    $total_tasks_ujian_tender = 0;
}



$total_records = 0;

if (isset($_SESSION['user_bahagian'])) {
   
	
    $query = "SELECT COUNT(*) AS total FROM permohonan_ujian WHERE ownership = '$user_bahagian' AND status_mohon = '1' AND application_id = '1'";
    $stmt = $conn->prepare($query);
    // $stmt->bind_param("s", $user_bahagian);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $total_records_berbayar = $row['total'];
    }
	 
	
	$query = "SELECT COUNT(*) AS total FROM permohonan_ujian WHERE ownership = '$user_bahagian' AND status_mohon = '1' AND application_id = '2' AND submitted_bahagian = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $user_bahagian);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $total_records_tidak_berbayar = $row['total'] ?? '0';
    }
	
	
	$query = "SELECT COUNT(*) AS total FROM permohonan_ujian WHERE status_mohon = '1' AND application_id = '3' AND submitted_bahagian = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $user_bahagian);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $total_records_tender = $row['total'];
    }
	
		$query = "SELECT COUNT(*) AS total FROM permohonan_sebutharga WHERE type = 'Tender'";
    $stmt = $conn->prepare($query);
    // $stmt->bind_param("s", $user_bahagian);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $total_records_mohon_sebut_harga = $row['total'];
    }
	
			$query = "SELECT COUNT(*) AS total FROM senarai_sebut_harga WHERE action_status IN ('BSPT','Selesai')";
    $stmt = $conn->prepare($query);
    // $stmt->bind_param("s", $user_bahagian);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $total_records_bspt = $row['total'];
    }
	
	
	
	
			$query = "SELECT COUNT(*) AS total FROM senarai_sebut_harga c, permohonan_ujian a
					left join rekod_bayaran b on a.id_pembayaran = b.id
					WHERE a.id_sebutharga = c.id AND a.status_laksana = '1'";
    $stmt = $conn->prepare($query);
    // $stmt->bind_param("s", $user_bahagian);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $total_records_kewangan = $row['total'];
    }
	
	
	$query = "SELECT COUNT(*) AS total FROM permohonan_lain_lain";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $total_permohonan_lain = $row['total'];
    }
    
	
    
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta http-equiv="X-UA-Compatible" content="ie=edge">
	<title>Portal eSMMB</title>
	<link rel="icon" type="image/x-icon" href="favicon.ico">
	<!-- ================== GOOGLE FONTS ==================-->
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
	
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

	
	<style>
	
	html, body {
    height: 100%;
    margin: 0;
    display: flex;
    flex-direction: column;
}

.content-wrapper {
    flex: 1 0 auto;
}

.footer {
    background-color: #ffffff;
    padding: 12px 0;
    font-size: 14px;
    color: #888;
    border-top: 1px solid #eee;
}




	.icon-rounded-warning {
    background-color: #FFD95F; /* Bootstrap Warning Color */
    color: white;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-size: 24px;
}

.icon-rounded-danger {
    background-color: #EAE2C6; /* Bootstrap Danger Color */
    color: white;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-size: 24px;
}


.btn-secondary {
    background-color: #C5BAFF !important; /* Change the button background */
    color: black !important; /* Change text color */
    border: none !important; /* Optional: remove border */
}

.btn-secondary:hover {
    background-color: #C4D9FF !important; /* Darker grey on hover */
	color: white !important; /* Change text color */
}




.btn-primary {
    background-color: #4793AF !important; /* Change the button background */
    color: white !important; /* Change text color */
    border: none !important; /* Optional: remove border */
}

.btn-primary:hover {
    background-color: #C4D9FF !important; /* Darker grey on hover */
	color: white !important; /* Change text color */
}

.btn-info,
.btn-info:visited,
.btn-info:focus,
.btn-info:hover,
.btn-info:active {
    color: white !important;
}

</style>

</head>
<body class="layout-horizontal menu-auto-hide" style="display: flex; flex-direction: column; min-height: 100vh;">
  <div id="app" style="flex: 1 0 auto;">
		<!-- START TOP HEADER WRAPPER -->
		<div class="header-wrapper">
			<?php include 'include/header-top.php'; ?>
			<?php include 'include/header-bottom.php'; ?>
		</div>
			<!-- END TOP HEADER WRAPPER -->
		<div class="content-wrapper">
			<div class="content container">
				<!--START PAGE HEADER -->
				<header class="page-header">
					<div class="d-flex align-items-center">
						<div class="mr-auto">
							<h1>Dashboard</h1>
						</div>
						
					</div>
				</header>
				<!--END PAGE HEADER -->
				<!--START PAGE CONTENT -->
				<section class="page-content">
					<div class="row">
					
				


<?php if (hasModuleAccess(4)): ?>
<div class="col-md-6 col-lg-4">
    <div class="card">
        <div class="card-body text-center">
            <div class="mb-3">
                <div class="icon-rounded icon-rounded-primary mx-auto">
                    <i class="fas fa-file-contract"></i>
                </div> 
            </div>
            <h5 class="card-title m-b-5">Permohonan Ujian Berbayar</h5>
            <div class="d-flex justify-content-center">
			
                <a href="pengurusan_ujian_berbayar.php" class="btn btn-secondary mx-2">
                    <i class="icon dripicons-list" style="color: white;"></i> Rekod 
                    <span class="badge badge-light"><?= $total_records_berbayar; ?></span> <!-- Dynamic Count -->
                </a>
				
				 <a href="#" class="btn btn-success mx-2 text-white">
                     <i class="fas fa-user" style="color: white;"></i> Tugas
                    <span class="badge badge-light"><?= $total_tasks_ujian_berbayar; ?></span> <!-- Dynamic Count -->
                </a>
				
				
            </div>
			<div class="mt-2">
			<a href="statistik_ujian_berbayar.php" class="btn btn-info mx-2">
                    <i class="fas fa-chart-bar" style="color: white;"></i> Statistik
                </a>
			</div>
				
				
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (hasModuleAccess(5)): ?>
<div class="col-md-6 col-lg-4">
    <div class="card">
        <div class="card-body text-center">
            <div class="mb-3">
                <div class="icon-rounded icon-rounded-primary mx-auto">
                    <i class="fas fa-file-contract"></i>
                </div> 
            </div>
            <h5 class="card-title m-b-5">Permohonan Ujian Tidak Berbayar</h5>
            <div class="d-flex justify-content-center">
			
                <a href="pengurusan_ujian_tidak_berbayar.php" class="btn btn-secondary mx-2">
                    <i class="icon dripicons-list" style="color: white;"></i> Rekod 
                    <span class="badge badge-light"><?= $total_records_tidak_berbayar; ?></span> <!-- Dynamic Count -->
                </a>
				
				   <a href="#" class="btn btn-success mx-2 text-white">
                    <i class="fas fa-user" style="color: white;"></i> Tugas 
                    <span class="badge badge-light"><?= $total_tasks_ujian_percuma; ?></span> <!-- Dynamic Count -->
                </a>
				
				
            </div>
				<div class="mt-2">
			<a href="statistik_ujian_tidak_berbayar.php" class="btn btn-info mx-2">
                    <i class="fas fa-chart-bar" style="color: white;"></i> Statistik
                </a>
				</div>
        </div>
    </div>
</div>
<?php endif; ?>


<?php if (hasModuleAccess(6)): ?>
<div class="col-md-6 col-lg-4">
    <div class="card">
        <div class="card-body text-center">
            <div class="mb-3">
                <div class="icon-rounded icon-rounded-primary mx-auto">
                    <i class="fas fa-file-contract"></i>
                </div> 
            </div>
            <h5 class="card-title m-b-5">Permohonan Ujian Tender</h5>
            <div class="d-flex justify-content-center">
			
                <a href="pengurusan_ujian_tender.php" class="btn btn-secondary mx-2">
                    <i class="icon dripicons-list" style="color: white;"></i> Rekod 
                    <span class="badge badge-light"><?= $total_records_tender; ?></span> <!-- Dynamic Count -->
                </a>
				
				<a href="#" class="btn btn-success mx-2 text-white">
                    <i class="fas fa-user" style="color: white;"></i> Tugas
                    <span class="badge badge-light"><?= $total_tasks_ujian_tender; ?></span> <!-- Dynamic Count -->
                </a>
				
				
            </div>
			
			<div class="mt-2">
			<a href="statistik_ujian_tender.php" class="btn btn-info mx-2">
                    <i class="fas fa-chart-bar" style="color: white;"></i> Statistik
                </a>
				</div>
				
        </div>
    </div>
</div>
<?php endif; ?>


<?php if (hasModuleAccess(7)): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card">
            <div class="card-body text-center">
			<div class="mb-3">
                <div class="icon-rounded icon-rounded-accent mx-auto">
                  <i class="fas fa-layer-group"></i>
                </div> </div>
                <h5 class="card-title m-b-5">Permohonan Lain-Lain</h5>
                <div class="d-flex justify-content-center">
                   
                    <a href="pengurusan_permohonan_lain2.php" class="btn btn-secondary mx-2">
                        <i class="icon dripicons-list" style="color: white;"></i> Rekod 
						<span class="badge badge-light"><?= $total_permohonan_lain; ?></span>
                    </a>
					
					<a href="statistik_mohon_lain.php" class="btn btn-info mx-2">
						<i class="fas fa-chart-bar" style="color: white;"></i> Statistik
					</a>
				
                </div>
            </div>
        </div>
    </div> 
	<?php endif; ?>
	

<?php if (hasModuleAccess(12)): ?>
				 <div class="col-md-6 col-lg-4">
        <div class="card">
            <div class="card-body text-center">
			<div class="mb-3">
                <div class="icon-rounded icon-rounded-accent mx-auto">
                  <i class="fas fa-file-invoice-dollar"></i>
                </div> </div>
                <h5 class="card-title m-b-5">Permohonan Sebut Harga</h5>
                <div class="d-flex justify-content-center">
                   
                    <a href="pengurusan_sebutharga.php" class="btn btn-secondary mx-2">
                        <i class="icon dripicons-list" style="color: white;"></i> Rekod <span class="badge badge-light"><?= $total_records_mohon_sebut_harga; ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
	<?php endif; ?>
	
	
	<?php if (hasModuleAccess(8)): ?>
				 <div class="col-md-6 col-lg-4">
        <div class="card">
            <div class="card-body text-center">
			<div class="mb-3">
                <div class="icon-rounded icon-rounded-accent mx-auto">
                  <i class="fas fa-file-invoice-dollar"></i>
                </div> </div>
                <h5 class="card-title m-b-5">Rekod Sebut Harga BPSPT</h5>
                <div class="d-flex justify-content-center">
                   
                    <a href="pengurusan_sebutharga_bspt.php" class="btn btn-secondary mx-2">
                        <i class="icon dripicons-list" style="color: white;"></i> Rekod <span class="badge badge-light"><?= $total_records_bspt; ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
	<?php endif; ?>
	 
	
	<?php if (hasModuleAccess(13)): ?>
				 <div class="col-md-6 col-lg-4">
        <div class="card">
            <div class="card-body text-center">
			<div class="mb-3">
                <div class="icon-rounded icon-rounded-accent mx-auto">
                  <i class="fas fa-credit-card"></i>
                </div> </div>
                <h5 class="card-title m-b-5">Pengurusan Kewangan</h5>
                <div class="d-flex justify-content-center">
                   
                    <a href="pengurusan_kewangan.php" class="btn btn-secondary mx-2">
                        <i class="icon dripicons-list" style="color: white;"></i> Rekod <span class="badge badge-light"><?php echo $total_records_kewangan; ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
	<?php endif; ?>



	
	
	
</div>

					
																</section>
																<!--END PAGE CONTENT -->
															</div>
															
															



														</div>
														<!-- END CONTENT WRAPPER -->
													
														<!-- ================== GLOBAL VENDOR SCRIPTS ==================-->
														<script src="assets/vendor/modernizr/modernizr.custom.js"></script>
														<script src="assets/vendor/jquery/dist/jquery.min.js"></script>
														<script src="assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
														<script src="assets/vendor/js-storage/js.storage.js"></script>
														<script src="assets/vendor/js-cookie/src/js.cookie.js"></script>
														<script src="assets/vendor/pace/pace.js"></script>
														<script src="assets/vendor/metismenu/dist/metisMenu.js"></script>
														<script src="assets/vendor/switchery-npm/index.js"></script>
														<script src="assets/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.concat.min.js"></script>
														<!-- ================== PAGE LEVEL VENDOR SCRIPTS ==================-->
														<script src="assets/vendor/countup.js/dist/countUp.min.js"></script>
														<script src="assets/vendor/chart.js/dist/Chart.bundle.min.js"></script>
														<script src="assets/vendor/flot/jquery.flot.js"></script>
														<script src="assets/vendor/jquery.flot.tooltip/js/jquery.flot.tooltip.min.js"></script>
														<script src="assets/vendor/flot/jquery.flot.resize.js"></script>
														<script src="assets/vendor/flot/jquery.flot.time.js"></script>
														<script src="assets/vendor/flot.curvedlines/curvedLines.js"></script>
														<script src="assets/vendor/datatables.net/js/jquery.dataTables.js"></script>
														<script src="assets/vendor/datatables.net-bs4/js/dataTables.bootstrap4.js"></script>
														<!-- ================== GLOBAL APP SCRIPTS ==================-->
														<script src="assets/js/global/app.js"></script>
														<!-- ================== PAGE LEVEL SCRIPTS ==================-->
													
														

		<script>
    $(document).ready(function () {
        $('#senarai-tugasan-table').DataTable({
            "pageLength": 5, // Show 5 tasks per page
            "lengthChange": false, // Disable option to change number of rows
            "ordering": true, // Enable sorting
            "columnDefs": [{ "orderable": false, "targets": 4 }] // Disable sorting on "Tindakan" column
        });
    });
</script>										
	
</div>


<?php if (isset($_SESSION['success'])): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Berjaya!',
    text: '<?= $_SESSION['success']; ?>',
    confirmButtonColor: '#3085d6',
    confirmButtonText: 'OK'
});
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<script>
Swal.fire({
    icon: 'error',
    title: 'Ralat!',
    text: '<?= $_SESSION['error']; ?>',
    confirmButtonColor: '#d33',
    confirmButtonText: 'OK'
});
</script>
<?php unset($_SESSION['error']); endif; ?>
<?php include 'include/footer.php'; ?>


													</body>
													</html>
