<?php
session_start();
require 'include/protected.php';
require 'config/db.php';
include 'functions/functions.php';

$conn = getDbConnection();


require_once 'config/config.php';
require_once 'classes/encryptor.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

if (!hasModuleAccess(7)) {
    header('Location: dashboard.php');
    exit;
}

if (!isset($_GET['id'])) {
        echo "<script>alert('Invalid request!'); window.location='dashboard.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];
$user_unit = $_SESSION['user_unit'];
$user_bahagian = $_SESSION['user_bahagian'];
$ownership = 'NO'; // Default
$members = 'NO'; // Default value
$bpspt_role = 'NO';

$stride_id = $encryptor->decrypt($_GET['id']);

//check if user is allowed to access this record base on the same bahagian
$stmt = $conn->prepare("SELECT 1 FROM permohonan_lain_lain WHERE ownership = ? AND stride_id = ? LIMIT 1");
$stmt->bind_param("ss", $user_bahagian, $stride_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $ownership = 'YES';
}



//check if user is a members of this record
$stmt = $conn->prepare("SELECT 1 FROM pll_ahli WHERE stride_id = ? AND ahli_nama = ? LIMIT 1");
$stmt->bind_param("ss", $stride_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $members = 'YES';
}



//check if user is a members of this record
$stmt = $conn->prepare("SELECT 1 from users WHERE id = ? AND BPSPT_role = 'ÝES'");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $bpspt_role = 'YES';
}

$stmt->close();

if ($bpspt_role === 'NO')
{

		if ($ownership === 'NO' && $members === 'NO') {
			echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
			echo "...";
			echo "<script>
				Swal.fire({
					icon: 'warning',
					title: 'Akses Ditolak',
					text: 'Maaf, anda tidak dibenarkan untuk melihat rekod ini. Hanya pemilik rekod dah ahli berdaftar sahaja dibenarkan.',
					confirmButtonText: 'Kembali'
				}).then(() => {
					window.history.back();
				});
			</script>";
			exit; // Prevent further script execution
		}
}


if (!isset($_GET['show'])) { $show = ''; }
else { $show = $_GET['show']; }

if (!$stride_id) {
    die("Invalid ID format or decryption failed.");
}



$query = "SELECT pll.*, 
                 llpl.nama AS jenis_permohonan , llpl.turn_around_time AS TAT,
				 lup.nama AS unit_pengguna,
				 lkp.nama AS kategori_pelanggan,
				 lbp.nama AS bahagian_pelanggan , lup.nama AS unit_pelanggan,
				 app.*
          FROM permohonan_lain_lain pll,
		  lookup_jenis_perkhidmatan_lain llpl,
		  lookup_kategori_pelanggan lkp,
		  applicants app
		  LEFT JOIN lookup_bahagian_pengguna lbp ON lbp.id = app.stride_bahagian
		  LEFT JOIN lookup_unit_pengguna lup ON lup.id = app.stride_unit
          WHERE pll.stride_id = ?
		  AND pll.application_id = llpl.id
		  AND app.id = pll.applicant_id
		  AND lkp.id = app.category_id"; 
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('No records found!'); window.location='dashboard.php';</script>"; 
    exit;
}
 
$data = $result->fetch_assoc();


$moduleid = 7;
handleModuleRoleSwitch($moduleid);
$id_tindakan = getActiveModuleRole($moduleid) ?? '';
$_SESSION['role_lain2'] = $id_tindakan;



if($data['application_id'] == '1')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Perkhidmatan Teknikal / Rundingan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";

}
if($data['application_id'] == '2')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Perkhidmatan Teknikal / Rundingan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
}
if($data['application_id'] == '3')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Perkhidmatan Teknikal / Rundingan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
}
if($data['application_id'] == '4')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Perkhidmatan Teknikal / Rundingan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
} 
if($data['application_id'] == '5')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Siasatan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
}
if($data['application_id'] == '6')
{ 
$headingTwo1 = "Keperluan Kerja (terangkan secara ringkas mengenai keperluan permintaan)";
$headingTwo2 = "Tajuk Kerja";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
}
if($data['application_id'] == '7')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Sewaan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan"; 
}
if($data['application_id'] == '8')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Siasatan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
$headingEight1 =  "Perincian Penyiasatan"; 
$headingEight2 = "Maklumat-Maklumat Penyiasatan / Bukti / Pengujian Samada Di Dalam Makmal Atau Lokasi Luar";
}
if($data['application_id'] == '9')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Kajian Kes";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Kajian Kes";
$headingEight1 =  "Perincian Kajian Kes"; 
$headingEight2 = "Maklumat-Maklumat Kajian Kes / Bukti / Pengujian Samada Di Dalam Makmal Atau Lokasi Luar";
}
if($data['application_id'] == '10')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Siasatan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian UAT";
$headingEight1 =  "Perincian UAT"; 
$headingEight2 = "Maklumat-Maklumat UAT / Bukti / Pengujian Samada Di Dalam Makmal Atau Lokasi Luar";
}
if($data['application_id'] == '11')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Siasatan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Ujinilai";
$headingEight1 =  "Perincian Ujinilai"; 
$headingEight2 = "Maklumat-maklumat Ujinilai / Bukti / Pengujian Samada Didalam Makmal Atau Lokasi Luar";

}
if($data['application_id'] == '12')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Siasatan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penilaian Teknikal";
$headingEight1 =  "Perincian Penilaian Teknikal"; 
$headingEight2 = "Maklumat-maklumat Penilaian Teknikal Tender / Sebutharga / Bukti / Pengujian Samada Didalam Makmal Atau Lokasi Luar";

}

if($data['application_id'] == '14')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Perkhidmatan Teknikal / Rundingan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
} 

if($data['application_id'] == '15')
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Perkhidmatan Teknikal / Rundingan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
} 

if($data['application_id'] == '16') //ikut kod 4 (FAT)
{ 
$headingTwo1 = "Keterangan Alat / Bahan Untuk Perkhidmatan Teknikal / Rundingan (jika ada)";
$headingTwo2 = "Tajuk / Keterangan Permohonan";
$headingSeven1 =  "Maklumat Keahlian Penyiasatan";
} 

  


// Fetch details from `pll_permohonan`
$query = "SELECT pllm.*, lbp.nama AS bahagian_permohonan , lup.nama AS unit_permohonan
FROM pll_permohonan  pllm
LEFT JOIN lookup_bahagian_pengguna lbp ON lbp.id = pllm.bahagian
LEFT JOIN lookup_unit_pengguna lup ON lup.id = pllm.unit
WHERE pllm.stride_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();
$data_permohonan = $result->fetch_assoc();


// Fetch details from `pll_perincian_teknikal`
$query = "SELECT ppt.* 
FROM pll_perincian_teknikal  ppt
WHERE ppt.stride_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();
$data_perincian = $result->fetch_assoc();

$query = "SELECT * 
FROM pll_penghantar
WHERE stride_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();
$data_hantar = $result->fetch_assoc();

$query = "SELECT * 
FROM pll_sewaan
WHERE stride_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();
$data_sewa = $result->fetch_assoc();

$query = "SELECT * 
FROM pll_perincian_fabrikasi
WHERE stride_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();
$data_fabrikasi = $result->fetch_assoc();




$query = "SELECT * 
FROM pll_keperluan_fabrikasi 
WHERE fabrikasi_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $data_fabrikasi['id']);
$stmt->execute();
$result = $stmt->get_result();
$data_keperluan_fabrikasi = $result->fetch_assoc();

$stmt->close();



// Fetch Kategori Pelanggan
$query_pelanggan = "SELECT id, nama FROM lookup_kategori_pelanggan  where status = '1' ORDER BY nama ASC";
$result_pelanggan = $conn->query($query_pelanggan);

$query_bahagian = "SELECT id, nama FROM lookup_bahagian_pengguna  where status = '1' ORDER BY nama ASC";
$result_bahagian = $conn->query($query_bahagian);

$query_bahagian2 = "SELECT id, nama FROM lookup_bahagian_pengguna  where status = '1' ORDER BY nama ASC";
$result_bahagian2 = $conn->query($query_bahagian2);

$query_bahagian3 = "SELECT id, nama FROM lookup_bahagian_pengguna  where status = '1' ORDER BY nama ASC";
$result_bahagian3 = $conn->query($query_bahagian3);

$query_bahagian4 = "SELECT id, nama FROM lookup_bahagian_pengguna  where status = '1' ORDER BY nama ASC";
$result_bahagian4 = $conn->query($query_bahagian4);

$query_bahagian5 = "SELECT id, nama FROM lookup_bahagian_pengguna where status = '1' ORDER BY nama ASC";
$result_bahagian5 = $conn->query($query_bahagian5);

$stride_id_safe = $conn->real_escape_string($stride_id);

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
	
	
	

	


<!-- jQuery and Bootstrap (already in your project) -->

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
					<section class="page-content container">
						<div class="row">
							<div class="col-md-12">
							
							
				
							
<div class="alert alert-info alert-dismissible fade show clearfix" role="alert">
    <strong><?php echo $data['jenis_permohonan']; ?> (<?php echo $data['stride_id']; ?>)</strong>
    <span class="float-right d-flex align-items-center">
        <?php renderModuleRoleSwitcher(7); ?>
    </span>
    
    <a href="pengurusan_permohonan_lain2.php" class="btn btn-md btn-warning float-right">
        <i class="fas fa-arrow-left text-black"></i> <font color=black>Kembali Ke Senarai</font>
    </a>
</div>

<?php if($data['status'] == 'SELESAI') { ?>
<div class="alert alert-success alert-dismissible fade show" role="alert"  style="color: white;" >
    <strong>Perhatian!</strong> Rekod ini telah berstatus <strong>SELESAI</strong>. Sebarang kemaskini atau pindaan tidak dibenarkan.
</div>
<?php } ?>
 
										
							
							<!-- accordian start here -->
							<div class="accordion" id="accordion">
							
							<!-- Semua Role boleh kemaskini -->
							<?php include 'tab_lainlain/pelanggan.php'; ?>
							
							
							<!-- Hanya Role Pengesah boleh kemaskini -->
							<?php if($data['application_id'] != '6') { ?>
							<?php include 'tab_lainlain/permohonan.php'; ?>
							<?php } ?>
							
							<!-- Hanya Role Pengesah boleh kemaskini -->
							<?php if($data['application_id'] == '6') { ?>
							<?php include 'tab_lainlain/permohonan_fabrikasi.php'; ?>
							<?php } ?>
							
							<?php if($data_permohonan['bahagian_permohonan'] && $data_permohonan['unit_permohonan']) { ?>
							<!-- Hanya Role Pelaksana boleh kemaskini --> 
							<?php if($data['application_id'] == '6') { ?> 
							<?php include 'tab_lainlain/perincian_fabrikasi.php'; ?>
							<?php } ?>
							
							
							<!-- Hanya Role Pelaksana boleh kemaskini -->
							<?php if($data['application_id'] == '6') { ?>
							<?php include 'tab_lainlain/pengesahan_fabrikasi.php'; ?>
							<?php } ?>
							
							
							<!-- Hanya Role Pelaksana boleh kemaskini -->
							<?php if (in_array($data['application_id'], ['1', '2', '3', '4', '5', '14','15', '16'])) { ?>
							<?php include 'tab_lainlain/keahlian_teknikal.php'; ?>
							<?php } ?>
							
							
							<!-- Hanya Role Pelaksana boleh kemaskini -->
							<?php if (in_array($data['application_id'], ['1', '2', '3', '4', '5', '14','15', '16'])) { ?>
							<?php include 'tab_lainlain/perincian_teknikal.php'; ?>	
							<?php } ?>
							
							
							<!-- Hanya Role Pelaksana boleh kemaskini -->							
							<?php if($data['application_id'] == '7') { ?>
							<?php include 'tab_lainlain/perincian_sewaan.php'; ?>	
							<?php } ?>
							
							
							<!-- Hanya Role Pelaksana boleh kemaskini -->
							<?php if (in_array($data['application_id'], ['8', '9', '10', '11', '12'])) { ?>
							<?php include 'tab_lainlain/keahlian_lainlain.php'; ?>
							<?php } ?>
							
							
							<!-- Hanya Role Pelaksana boleh kemaskini -->
							<?php if (in_array($data['application_id'], ['8', '9', '10', '11', '12'])) { ?>
							<?php include 'tab_lainlain/perincian_lainlain.php'; ?>	
							<?php } ?>
							

							<!-- Hanya Role Pelaksana boleh kemaskini -->
							<?php if (in_array($data['application_id'], ['8', '9', '10'])) { ?>
							<?php include 'tab_lainlain/maklumat_penghantar.php'; ?>
							<?php } ?>
								
							
							<!-- Hanya Role Pelaksana boleh kemaskini -->
							<?php if($data['application_id'] != '6' ) { ?>
							<?php include 'tab_lainlain/lampiran.php'; ?>	
							<?php } ?>
							
							<?php if($data['status_bayaran'] == 'BAYAR' ) { 
							
							$sql = "SELECT 1 FROM permohonan_sebutharga WHERE portal_id = ? LIMIT 1";
							$stmt = $conn->prepare($sql);
							$stmt->bind_param("s", $stride_id);
							$stmt->execute();
							$stmt->store_result();

									if ($stmt->num_rows > 0) {
										// At least one record found
										// Do something if exists
										include 'tab_lainlain/senarai_sebutharga.php';
									} else {
										// No record found
										// put form to request for quotation here
										include 'tab_lainlain/mohon_sebutharga.php';
									}
									$stmt->close();
							
							} ?>
							
							
							
									<?php if($data['status_bayaran'] == 'PERCUMA' ) { 
							
							$sql = "SELECT 1 FROM pll_ujian_tidak_berbayar  WHERE stride_id = ? LIMIT 1";
							$stmt = $conn->prepare($sql);
							$stmt->bind_param("s", $stride_id);
							$stmt->execute();
							$stmt->store_result();

									if ($stmt->num_rows == 0) {
									include 'tab_lainlain/mohon_ujian.php';
									} 
									$stmt->close();
							 
							} ?>
							
							
						
						
							
							<?php 
							
							$sql = "SELECT 1 FROM rekod_ujian WHERE stride_id = ? LIMIT 1";
							$stmt = $conn->prepare($sql);
							$stmt->bind_param("s", $stride_id);
							$stmt->execute();
							$stmt->store_result();

									if ($stmt->num_rows > 0) {
										// At least one record found
										// Do something if exists
										include 'tab_lainlain/senarai_ujian.php';
									} else {
										// No record found
										// put form to request for quotation here
										//include 'tab_lainlain/mohon_ujian.php';
									}
									$stmt->close();
							
							 ?>
							 
							 <?php 
							 
							} ?>
							<!-- Semua Role boleh view -->
							<?php include 'tab_lainlain/log.php'; ?>
							
							 
							</div>
							<!-- accordian end here -->
							
						
		</div>
					</section>		

				
					
																<!--END PAGE CONTENT -->
															</div>
															
														</div></div></div>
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
	


														

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Bootstrap Datepicker CSS/JS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/css/bootstrap-datepicker.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/js/bootstrap-datepicker.min.js"></script>
	


												
<script>
        function checkApplicant() {
            var searchQuery = $("#searchApplicant").val();
            $.ajax({
                url: "check_applicant.php",
                type: "POST",
                data: { searchQuery: searchQuery },
                success: function(response) {
                    $("#applicantResult").html(response);
                }
            });
        }
    </script>
	
	<script>
	function resetSearch() {
    // Clear search input
    $("#searchApplicant").val("");

    // Clear search results
    $("#applicantResult").html("");

    // Clear all applicant input fields
    $("#applicant_type").val("individual");
    $("#name").val("");
    $("#nric").val("");
    $("#email").val("");
    $("#telephone").val("");
    $("#address").val("");
	$("#company_name").val("");
	$("#jawatan").val("");
	
}

</script>




<script>
document.addEventListener("DOMContentLoaded", function() {
    // List of input IDs that need to be automatically capitalized
    const capitalizeFields = [
        "name", "jawatan", "company_name", "address", 
        "rujukan_pelanggan", "rujukan_tender", "penghantar", 
        "penghantar_nama"
    ];

    capitalizeFields.forEach(function(id) {
        let inputField = document.getElementById(id);
        if (inputField) {
            inputField.addEventListener("input", function() {
                this.value = this.value.toUpperCase(); // Convert input to uppercase
            });
        }
    });

    // Phone number formatting (XXX-XXXXXXX) for telephone fields
    function formatPhoneNumber(input) {
        let value = input.value.replace(/\D/g, ""); // Remove non-numeric characters
        if (value.length > 3) {
            value = value.slice(0, 3) + "-" + value.slice(3, 13); // Add dash after 3rd digit
        }
        input.value = value.slice(0, 13); // Ensure max length is 11 characters including '-'
    }
	
	    function formatPhoneNumber2(input) {
        let value = input.value.replace(/\D/g, ""); // Remove non-numeric characters
        if (value.length > 3) {
            value = value.slice(0, 2) + "-" + value.slice(2, 13); // Add dash after 3rd digit
        }
        input.value = value.slice(0, 13); // Ensure max length is 11 characters including '-'
    }

    document.getElementById("telephone").addEventListener("input", function() {
        formatPhoneNumber(this);
    });
	
			    // document.getElementById("telephone_office").addEventListener("input", function() {
        // formatPhoneNumber2(this);
    // });


    document.getElementById("penghantar_telefon").addEventListener("input", function() {
        formatPhoneNumber(this);
    });
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    let tatField = document.getElementById("tat");
    let rujukanTenderContainer = document.getElementById("rujukan_tender_container");
    let rujukanTenderInput = document.getElementById("rujukan_tender");

    tatField.addEventListener("change", function () {
        if (tatField.value === "45") {
            rujukanTenderContainer.style.display = "block"; // Show field
            rujukanTenderInput.setAttribute("required", "true"); // Make required
        } else {
            rujukanTenderContainer.style.display = "none"; // Hide field
            rujukanTenderInput.removeAttribute("required"); // Remove required
            rujukanTenderInput.value = ""; // Clear value when hidden
        }
    });
});
</script>
<script>
$(document).ready(function () {
    // Initialize all .datepicker fields
    $('.datepicker').datepicker({
        format: 'dd-mm-yyyy',
        autoclose: true,
        todayHighlight: true
    });

    // Set today’s date for Tarikh Terima Surat only
    let today = new Date();
    let formattedToday = ("0" + today.getDate()).slice(-2) + "-" +
                         ("0" + (today.getMonth() + 1)).slice(-2) + "-" +
                         today.getFullYear();

    $('#tarikh_terima_surat').datepicker();
	$('#tarikh_jangka_terima_sampel').datepicker();
	$('#tarikh_permohonan').datepicker();
	 //$('#tarikh_permohonan').datepicker('update', formattedToday);
});
</script>
<script>
function salinMaklumat() {
    document.getElementById('penghantar_nama').value = document.getElementById('name').value;
    document.getElementById('penghantar_emel').value = document.getElementById('email').value;
    document.getElementById('penghantar_telefon').value = document.getElementById('telephone').value;
}
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusSelect = document.getElementById('status');
    const pembatalanGroup = document.getElementById('pembatalan-group');
    const pembatalanTextarea = document.getElementById('keterangan_pembatalan');

    function togglePembatalan() {
        if (statusSelect.value === 'Permohonan Dibatalkan') {
            pembatalanGroup.style.display = 'block';
            pembatalanTextarea.setAttribute('required', 'required');
        } else {
            pembatalanGroup.style.display = 'none';
            pembatalanTextarea.removeAttribute('required');
            pembatalanTextarea.value = ''; // Optional: Clear the field
        }
    }

    statusSelect.addEventListener('change', togglePembatalan);
    togglePembatalan(); // Initial call on page load
});
</script>






<script>
  function toggleLainLainInput(value) {
    const lainLainRow = document.getElementById('lainLainRow');
    const lainLainInput = document.getElementById('lain_lain_fasiliti');

    if (value === "Lain-Lain") {
      lainLainRow.style.display = 'flex';
      lainLainInput.required = true;
    } else {
      lainLainRow.style.display = 'none';
      lainLainInput.value = '';
      lainLainInput.required = false;
    }
  }
</script>

 
 
<footer class="footer text-center">
    <div class="container">
        <span class="text-muted">Hak Milik Terpelihara STRIDE &copy; 2025</span>
    </div>
</footer>

</body>
</html>
