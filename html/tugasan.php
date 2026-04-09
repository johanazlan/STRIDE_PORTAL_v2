<?php

session_start();

include 'include/protected.php';
require_once 'config/config.php';       // Loads ENCRYPTION_KEY
require_once 'classes/encryptor.php';     // Loads Encryptor class

$encryptor = new Encryptor(ENCRYPTION_KEY);



?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta http-equiv="X-UA-Compatible" content="ie=edge">
	<title>Portal eSMMB</title>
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
	


	
	<style>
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

</style>

</head>
<body class="layout-horizontal menu-auto-hide">
	<!-- START APP WRAPPER -->
	<div id="app">
		<!-- START TOP HEADER WRAPPER -->
		<div class="header-wrapper">
			<?php include 'include/header-top.html'; ?>
			<?php include 'include/header-bottom.html'; ?>
		</div>
			<!-- END TOP HEADER WRAPPER -->
		<div class="content-wrapper">
			<div class="content container">
				<!--START PAGE HEADER -->
			
				<!--END PAGE HEADER -->
				<!--START PAGE CONTENT -->
				<section class="page-content">
					

					<div class="row">
						<div class="col-lg-12 col-xl-12">
							<div class="card">
								<div class="card-header"><!--Recent Transactions --><h1>Senarai Tugasan</h1>
									<ul class="actions top-right">
										<li><a href="javascript:void(0)" data-q-action="card-expand"><i class="icon dripicons-expand-2"></i></a></li>
									</ul>
								</div>
								<div class="card-body">
									<div class="table-responsive">
										<table id="senarai-tugasan-table" class="table table-striped table-bordered" style="width:100%">
											<thead>
											<tr>
																
											<th>Stride ID</th>
											<th>Kategori</th>
											<th>Jenis Permohonan</th>
											<th>Tarikh & Masa Mohon</th>
											<th>Tindakan</th>
											<th class="no-sort">Papar</th>
										</tr>
											</thead>
									<?php
require 'config/db.php';
$conn = getDbConnection();

$user_id = $_SESSION['user_id'];
$user_bahagian = $_SESSION['user_bahagian'];

// Step 1: Get the user's role under module 4
$stmt = $conn->prepare("
    SELECT r.name 
    FROM user_module_roles umr
    JOIN roles r ON umr.role_id = r.id
    WHERE umr.user_id = ? AND umr.module_id = 4
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_role = $result->fetch_assoc()['name'] ?? null;
$stmt->close();

// Step 2: If no role, no data
if (!$user_role) {
    echo "<tr><td colspan='6'><center>Tiada tugasan tersedia.</center></td></tr>";
} else {
    // Step 3: Fetch data based on role
    $stmt = $conn->prepare("
        SELECT 
            p.stride_id, p.id_tindakan,
            'Permohonan Ujian' AS kategori, 
            lju.nama AS jenis_permohonan, 
            DATE_FORMAT(p.date_created, '%d-%m-%Y %H:%i:%s') AS tarikh_mohon
        FROM permohonan_ujian p
        LEFT JOIN lookup_jenis_ujian lju ON p.application_id = lju.id
        WHERE  p.ownership = ? order by p.id desc
    ");
    $stmt->bind_param("s",  $user_bahagian);
    $stmt->execute();
    $result = $stmt->get_result();
	
	//p.id_tindakan = ? $user_role,
     

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
			
			$encrypted_id = $encryptor->encrypt($row['stride_id']);
			
            echo "<tr>
                <td><a href='tugasan_utama.php?id={$encrypted_id}' class='text-primary'>{$row['stride_id']}</a></td>
                <td><span class='badge badge-primary'>{$row['kategori']}</span></td>
                <td>{$row['jenis_permohonan']}</td>
                <td>{$row['tarikh_mohon']}</td>
                <td>{$row['id_tindakan']}</td>
                <td><center><a href='tugasan_utama.php?id={$encrypted_id}' class='text-primary'><i class='fas fa-search'></i></a></center></td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='6'><center>Tiada tugasan tersedia.</center></td></tr>";
    }

    $stmt->close();
}
?>



										</table>
									</div>
								</div>
							</div>
						</div>
									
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
														<script src="assets/js/components/countUp-init.js"></script>
														<script src="assets/js/cards/counter-group.js"></script>
														<script src="assets/js/cards/recent-transactions.js"></script>
											
												
												

<script>
    $(document).ready(function () {
        $('#senarai-tugasan-table').DataTable({
            "pageLength": 10, // Show 5 tasks per page
            "lengthChange": false, // Disable option to change number of rows
            "ordering": true, // Enable sorting
            "columnDefs": [{ "orderable": false, "targets": 6 }] // Disable sorting on "Tindakan" column
        });
    });
</script>										


													</body>
													</html>
