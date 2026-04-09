<?php

session_start();

include 'include/protected.php';
include 'functions/functions.php';
require_once 'config/config.php';       // Loads ENCRYPTION_KEY
require_once 'classes/encryptor.php';     // Loads Encryptor class

$encryptor = new Encryptor(ENCRYPTION_KEY);

$user_bahagian = $_SESSION['user_bahagian'];
$user_id = $_SESSION['user_id'];

if (!hasModuleAccess(4)) {
    header('Location: dashboard.php');
    exit;
}

handleModuleRoleSwitch(4);

require 'config/db.php';
$conn = getDbConnection();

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
<body class="layout-horizontal menu-auto-hide" style="display: flex; flex-direction: column; min-height: 100vh;">
  <div id="app" style="flex: 1 0 auto;">
  
  
		<!-- START TOP HEADER WRAPPER -->
		<div class="header-wrapper">
			<?php include 'include/header-top.php'; ?>
			<?php include 'include/header-bottom.php'; ?>
			
			<?php //include 'include/header-top.html'; ?>
			<?php //include 'include/header-bottom.html'; ?>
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
							
							
							<!-- Card with DataTable -->
<div class="card">
<div class="card-header d-flex align-items-center justify-content-between">
  <h1 class="mb-0">Permohonan Ujian Berbayar</h1>

  <div class="ml-auto d-flex">
    <?php renderModuleRoleSwitcher(4); ?>
    <?php if (hasRole(4, 'Pengguna')): ?>
      <a href="mohon_ujian_berbayar.php" class="btn btn-primary mr-2">
        <i class="fas fa-plus-circle text-white mr-1"></i> 
        <span class="text-white">Daftar Permohonan</span>
      </a>
    <?php endif; ?>

    <a href="dashboard.php" class="btn btn-secondary">
      <i class="fas fa-arrow-left text-white mr-1"></i> 
      <span class="text-white">Kembali ke Dashboard</span>
    </a>
  </div>
</div>

    <div class="card-body">
        <div class="table-responsive">
            <table id="senarai-sebutharga-table" class="table table-striped table-bordered" style="width:100%">
                <thead>
                    <tr>
					<th style="width:5%"><center>No.</center></th>
                        <th style="width:15%"><center>ID STRIDE<br>(Tarikh Mohon)</center></th>
                  
						<!-- <th><center>Rujukan Pelanggan</center></th> -->
                        <th><center>Nama Pelanggan</center></th>
						 <th><center>Bahagian</center></th>
						 <th><center>Tajuk</center></th>
                        <th><center>Status Permohonan</center></th>
						<th class="no-sort"><center>Tindakan</center></th>
                        <th class="no-sort"><center>Papar</center></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
					


					$user_id = $_SESSION['user_id'];
					$user_bahagian = $_SESSION['user_bahagian'];
					
					$result = $conn->query("SELECT * FROM users WHERE id = '$user_id'");
					while ($row = $result->fetch_assoc()) {
					$officer_name =	$row['name'];
					$officer_email =	$row['email'];
					$officer_telephone =	$row['telephone'];
						
					}
					$no = 1;
                    $result = $conn->query("SELECT  a.nama as 'Bahagian',  permohonan_ujian.tajuk, permohonan_ujian.stride_id, permohonan_ujian.date_created, applicants.name, permohonan_ujian.id_tindakan
					FROM permohonan_ujian, users, applicants, lookup_bahagian_pengguna as a
					WHERE permohonan_ujian.applicant_id = applicants.id 
					AND permohonan_ujian.submitted_by = users.id 
					AND permohonan_ujian.application_id = '1' 
					AND permohonan_ujian.ownership = a.id
					AND permohonan_ujian.ownership = '$user_bahagian'
					ORDER BY permohonan_ujian.date_created DESC");
                    while ($row = $result->fetch_assoc()) {
						//AND permohonan_ujian.id_tindakan != 'Batal'	
						$app_status = '';
						
						if($row['id_tindakan'] == 'Pengesah') { $app_status = 'Permohonan Baru'; }
						if($row['id_tindakan'] == 'Pelaksana') { $app_status = 'Sedang Diproses'; }
						if($row['id_tindakan'] == 'Selesai') { $app_status = 'Selesai'; }
						
						$encrypted_id = $encryptor->encrypt($row['stride_id']);
						//<td>" . htmlspecialchars($row['rujukan_pelanggan']) . "</td>
                        echo "<tr>
						<td>" . $no. "</td>
						<td>" . $row['stride_id']. "<br>(" . date("d-m-Y", strtotime($row['date_created'])) . ")</td>

                            <td>" . htmlspecialchars($row['name']) . "</td>
							<td>" . htmlspecialchars($row['Bahagian']) . "</td>
                             <td>" . htmlspecialchars($row['tajuk']) . "</td>
                          
							  <td><center>". $app_status . "</center></td>
							    <td><center>". $row['id_tindakan'] . "</center></td>
                            ";
							
							
							echo "<td><center><a href='tugasan_utama.php?id={$encrypted_id}' class='text-primary'><i class='fas fa-info-circle text-success'></i>&nbsp;&nbsp;Papar</a></center></td>";
							
							
							// if($elims_stat != 'Received') { echo ""; }
							// else {
								// echo "
                              // <a href='#' data-toggle='modal' data-target='#modalPengesahan' 
							   // data-id='{$row['id']}'>
								// <i class='fas fa-check-circle text-success'></i>&nbsp;&nbsp;Pengesahan
							// </a>"; }
                            
							echo "</tr>"; 
						$no++;
                    }
                    ?>
                </tbody>
            </table>
		



							
							
						</div>
									
					</div>
					

				
					
																</section>
																<!--END PAGE CONTENT -->
															</div>
															
														</div>
														<!-- END CONTENT WRAPPER -->
													
													</div>
													</div>
													</div>
													</div>
													
<?php include 'include/footer.php'; ?>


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
										
												
													
										<!-- Initialize DataTable -->
<script>
    $(document).ready(function () {
        $('#senarai-sebutharga-table').DataTable({
            "pageLength": 25,
            "lengthChange": true,
            "ordering": true,
            "columnDefs": [{ "orderable": false, "targets": 6 }]
        });
    });
</script>


													</body>
													</html>
