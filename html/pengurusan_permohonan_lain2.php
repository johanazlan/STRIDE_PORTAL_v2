<?php

session_start();

include 'include/protected.php';
include 'functions/functions.php';
require_once 'config/config.php';       // Loads ENCRYPTION_KEY
require_once 'classes/encryptor.php';     // Loads Encryptor class
require 'config/db.php';
$conn = getDbConnection();
$encryptor = new Encryptor(ENCRYPTION_KEY);



$user_bahagian = $_SESSION['user_bahagian'];
$user_id = $_SESSION['user_id'];

if (!hasModuleAccess(7)) {
    header('Location: dashboard.php');
    exit;
}
handleModuleRoleSwitch(7);
$_SESSION['role_lain2'] = getActiveModuleRole(7) ?? '';


 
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
	
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


	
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
			
				<!--END PAGE HEADER -->
				<!--START PAGE CONTENT -->
				<section class="page-content">
					

					<div class="row">
						<div class="col-lg-12 col-xl-12">
							
							
							<!-- Card with DataTable -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
  <h1 class="mb-0">Pengurusan Permohonan Lain-Lain</h1>

  <div class="ml-auto d-flex">
    <?php renderModuleRoleSwitcher(7); ?>
    <?php if ($_SESSION['role_lain2'] == 'Pengguna'): ?>
      <button class="btn btn-primary mr-2" data-toggle="modal" data-target="#modalPilihPermohonan">
        <i class="fas fa-plus-circle text-white mr-1"></i> 
        <span class="text-white">Daftar Permohonan</span>
      </button>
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
                        <th style="width:15%" ><center>ID STRIDE</center></th>
                         <th  style="width:25%" ><center>Tajuk</center></th>
						 
                      <th  style="width:20%" ><center>Kategori</center></th>
					   <th  style="width:10%" ><center>Tarikh Daftar</center></th>
						<th style="width:15%" class="no-sort"><center>Status</center></th>
                        <th  style="width:10%" class="no-sort"><center>Papar</center></th>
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
                    $result = $conn->query("SELECT  a.tajuk, a.stride_id, a.date_created, applicants.name, 
					b.nama, a.status, a.status_bayaran
					FROM permohonan_lain_lain as a, users, applicants, lookup_jenis_perkhidmatan_lain as b
					WHERE a.applicant_id = applicants.id 
					AND a.application_id = b.id
					AND a.submitted_by = users.id ORDER BY a.date_created DESC");
                    while ($row = $result->fetch_assoc()) {
					
					if($row['status_bayaran'] == 'BAYAR') { $statusbayar = 'Berbayar'; }
					else { $statusbayar = 'Tidak Berbayar'; }
						
						$encrypted_id = $encryptor->encrypt($row['stride_id']);
						//<td>" . htmlspecialchars($row['rujukan_pelanggan']) . "</td>
                        echo "<tr>
						<td>" . $no. "</td>
						 <td>" . $row['stride_id']. "</td>
						 <td>" . $row['tajuk'] . "</td>
						
                           <td>" . htmlspecialchars($row['nama']) . " ($statusbayar)</td>
                              <td>" . date('d-m-Y', strtotime($row['date_created'])) . "</td>
                          
							  <td><center>" . htmlspecialchars($row['status']) . "</center></td> ";
							
							
							echo "<td><center><a href='mohon_lain_utama.php?id={$encrypted_id}' class='text-primary'><i class='fas fa-info-circle text-success'></i>&nbsp;&nbsp;Papar</a></center></td>";
							
						
                            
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
														
														</div></div></div></div>
														<!-- END CONTENT WRAPPER -->
													
														<!-- ================== GLOBAL VENDOR SCRIPTS ==================-->
														<script src="assets/vendor/modernizr/modernizr.custom.js"></script>
														<script src="assets/vendor/jquery/dist/jquery.min.js"></script>
														<script src="assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
																		<!-- ================== PAGE LEVEL VENDOR SCRIPTS ==================-->
													
														<script src="assets/vendor/datatables.net/js/jquery.dataTables.js"></script>
														<script src="assets/vendor/datatables.net-bs4/js/dataTables.bootstrap4.js"></script>
														<!-- ================== GLOBAL APP SCRIPTS ==================-->
														<script src="assets/js/global/app.js"></script>
														<!-- ================== PAGE LEVEL SCRIPTS ==================-->
														
														<script src="assets/js/cards/recent-transactions.js"></script>
										
												
													
										<!-- Initialize DataTable -->
<script>
    $(document).ready(function () {
        $('#senarai-sebutharga-table').DataTable({
            "pageLength": 10,
            "lengthChange": true,
            "ordering": true,
            "columnDefs": [{ "orderable": false, "targets": 6 }]
        });
    });
</script>


<!-- Modal Pilih Permohonan -->
<div class="modal fade" id="modalPilihPermohonan" tabindex="-1" aria-labelledby="modalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="mohon_lain_lain.php">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalLabel">Pilih Permohonan Perkhidmatan</h5>
       <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        
        <div class="modal-body">
          <div class="form-group mb-3">
            <label for="permohonan_id" class="form-label">Jenis Permohonan</label>
            <select class="form-control" name="permohonan_id" id="permohonan_id" required>
              <option value=""></option>
              <?php
              $result = $conn->query("SELECT id, nama FROM lookup_jenis_perkhidmatan_lain WHERE status = '1' ORDER BY id ASC");
              while ($row = $result->fetch_assoc()) {
                  echo "<option value='{$row['id']}'>" . htmlspecialchars($row['nama']) . "</option>";
              }
              ?>
            </select>
          </div>
		  
		  
		  <div class="form-group mb-3">
            <label for="permohonan_id" class="form-label">Kategori Permohonan</label>
            <select class="form-control" name="kategori_pemohon" required>
              <option value=""></option>
              <option value="DALAM">Pemohon Dalaman STRIDE</option>
			  <option value="LUAR">Pemohon Luar STRIDE</option>
            </select>
          </div>
		  
		  <div class="form-group mb-3">
            <label for="permohonan_id" class="form-label">Status Bayaran</label>
            <select class="form-control" name="status_bayaran" required>
              <option value=""></option>
              <option value="BAYAR">Berbayar</option>
			  <option value="PERCUMA">Tidak Berbayar</option>
            </select>
          </div>

          <div class="form-group">
            <label for="tajuk_permohonan" class="form-label">Tajuk Permohonan</label>
            <input type="text" class="form-control" name="tajuk_permohonan" id="tajuk_permohonan" 
              style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" 
              placeholder="Contoh: UJIAN BAHAN TAPAK" required>
          </div>
        </div>
         
        <div class="modal-footer">
        <button type="button" class="btn btn-danger" data-dismiss="modal">Tutup</button>
          <button type="submit" class="btn btn-primary">Teruskan</button>
        </div>
      </div>
    </form>
  </div>
</div>



<?php include 'include/footer.php'; ?>


													</body>
													</html>
