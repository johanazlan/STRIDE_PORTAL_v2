<?php
session_start();
include 'include/protected.php';
require 'config/db.php'; // Ensure database connection
require 'include/roles.php';
require_once 'functions/functions.php';
$conn = getDbConnection();

require_once 'config/config.php';
require_once 'classes/encryptor.php'; 


$ref = $_SERVER['HTTP_REFERER'] ?? '';
$refPath = $ref ? (parse_url($ref, PHP_URL_PATH) ?? '') : '';
 


$encryptor = new Encryptor(ENCRYPTION_KEY);

if (!isset($_GET['id'])) {
        echo "<script>alert('Invalid request!'); window.location='dashboard.php';</script>";
    exit;
}

if (!isset($_GET['show'])) { $show = ''; }
else { $show = $_GET['show']; }

$stride_id = $encryptor->decrypt($_GET['id']);

if (!$stride_id) {
    die("Invalid ID format or decryption failed.");
}

$user_id = $_SESSION['user_id'];


// $stride_id = $_GET['id'];
$user_unit = $_SESSION['user_unit'];

// Fetch details from `permohonan_ujian`
$query = "SELECT pu.*, pu.id_tindakan AS tindakansemasa,
                 lju.nama AS jenis_permohonan ,
				 lbp.nama AS bahagian_pengguna,
				 pu.ownership AS id_bahagian_pengguna,
				 lup.nama AS unit_pengguna,
				 lbp.kod AS kod_jilid
          FROM permohonan_ujian pu
          LEFT JOIN lookup_jenis_ujian lju ON pu.application_id = lju.id
		  LEFT JOIN lookup_bahagian_pengguna lbp ON lbp.id = pu.ownership
		  LEFT JOIN lookup_unit_pengguna lup ON lup.id = pu.unit_ownership
          WHERE pu.stride_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $stride_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('No records found!'); window.location='tugasan.php';</script>";
    exit;
}
 
$data = $result->fetch_assoc();
$stmt->close();
 
$kodbahagian = $data['ownership'];
$kodunit = $data['unit_ownership'];
$application_id = $data['application_id'];
$applicant_id = $data['applicant_id'];
$status_sah = $data['status_sah'];
$status_laksana = $data['status_laksana'];
$status_mohon_sebutharga = $data['status_mohon_sebutharga'];
$status_semak_sebutharga = $data['status_semak_sebutharga'];
$status_sah_sebutharga = $data['status_sah_sebutharga'];
$status_mohon_ujian = $data['status_mohon_ujian'];
$status_keputusan_ujian = $data['status_keputusan_ujian'];
$status_selesai = $data['status_selesai'];
$status_pembayaran = $data['status_pembayaran'];
$jenis_permohonan = $data['jenis_permohonan'];
$tindakansemasa = $data['tindakansemasa'];




$query = "SELECT app.*, lkp.nama as 'katpelanggan', lkp.id as 'idpelanggan'
          FROM applicants app, lookup_kategori_pelanggan lkp
		  WHERE app.category_id = lkp.id
          AND app.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $applicant_id);
$stmt->execute();
$result = $stmt->get_result();

$dataplgn = $result->fetch_assoc();
$stmt->close();




// Fetch Bahagian List for Dropdown
$bahagian_query = "SELECT id, nama FROM lookup_bahagian_pengguna WHERE status = '1' ORDER BY id ASC";
$result_bahagian = $conn->query($bahagian_query);

$unit_query = "SELECT id, nama FROM lookup_unit_pengguna WHERE id_bahagian = '$kodbahagian' and status = '1'  ORDER BY id ASC";
$result_unit= $conn->query($unit_query);

// Fetch Kategori Pelanggan
// $query_pelanggan = "SELECT id, nama FROM lookup_kategori_pelanggan ORDER BY nama ASC";
// $result_pelanggan = $conn->query($query_pelanggan);

$query_pelanggan = "SELECT id, nama FROM lookup_kategori_pelanggan  where status = '1' AND id != '6' ORDER BY nama ASC";
$result_pelanggan = $conn->query($query_pelanggan); 

$query_bahagian = "SELECT id, nama FROM lookup_bahagian_pengguna  where status = '1' ORDER BY nama ASC";
$result_bahagian = $conn->query($query_bahagian);

// Get the current progress from the database
$current_step = $data['id_tindakan'];  
$tindakan = $data['id_tindakan'];  

if($current_step == 'Pengguna') { $current_step = '1';}
if($current_step == 'Pengesah') { $current_step = '2';}
if($current_step == 'Pelaksana') { $current_step = '3';}
if($current_step == 'Pelulus') { $current_step = '4';}

function isActive($step, $current_step) {
    return $step <= $current_step ? 'active' : '';
}


if($application_id == '1') { $moduleid = '4'; $urlreturn = "pengurusan_ujian_berbayar.php";}
if($application_id == '2') { $moduleid = '5'; $urlreturn = "pengurusan_ujian_tidak_berbayar.php";}
if($application_id == '3') { $moduleid = '6'; $urlreturn = "pengurusan_ujian_tender.php";}

handleModuleRoleSwitch((int) $moduleid);
$id_tindakan = getActiveModuleRole((int) $moduleid) ?? '';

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



    

<!-- Progress Stepper CSS -->

    .progress-steps {
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
    }

    .step {
        text-align: center;
        position: relative;
    }

    .circle {
        width: 40px;
        height: 40px;
        line-height: 40px;
        border-radius: 50%;
        background: #ccc;
        color: white;
        font-weight: bold;
        text-align: center;
        display: inline-block;
        transition: all 0.3s ease;
    }

    .circle.active {
        background: #007bff; /* Bootstrap primary color */
        box-shadow: 0px 0px 8px rgba(0, 123, 255, 0.5);
    }

    .label {
        margin-top: 8px;
        font-size: 14px;
        font-weight: 600;
    }

    .line {
        flex: 1;
        height: 3px;
        background: #ccc;
        margin: 0 10px;
    }

    .line.active {
        background: #007bff;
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


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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
			
			
			
			<div class="container mt-3">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="progress-steps d-flex justify-content-between align-items-center">
                <!-- Step 1 -->
               <!-- Step 1 -->
<div class="step">
    <div class="circle <?= isActive(1, $current_step); ?>">1</div>
    <div class="label">Permohonan </div>
</div>

<div class="line <?= isActive(2, $current_step); ?>"></div>

<div class="step">
    <div class="circle <?= isActive(2, $current_step); ?>">2</div>
    <div class="label">Pengesahan</div>
</div>

<div class="line <?= isActive(3, $current_step); ?>"></div>

<!-- Step 2 -->
<div class="step">
    <div class="circle <?= isActive(3, $current_step); ?>">3</div>
    <div class="label">Pelaksanaan</div>
</div>

<div class="line <?php if($status_mohon_ujian == '1') { echo 'active'; } ?>"></div>

<!-- Step 3 -->
<div class="step">
    <div class="circle <?php if($status_mohon_ujian == '1') { echo 'active'; } ?>">4</div>
    <div class="label">Keputusan Ujian</div>
</div>
            </div>
        </div>
    </div>
</div>
    </div>
</div>


<section class="page-content container">
<div class="row">
							<div class="col-md-12">

<div class="d-flex justify-content-center">
    <div class="alert alert-danger" role="alert" style="width: 100%;">
        <?php
		 if($jenis_permohonan != 'Ujian Tender') { 
		if($tindakan == 'Pengguna' && $status_sah == '0') { echo "Rekod sedang menunggu <b><font color=yellow>Tindakan Pengguna</font></b>."; }
		elseif($tindakan == 'Pengesah' && $status_sah == '0') { echo "Rekod sedang menunggu <b><font color=yellow>Tindakan Pengesah</font></b>."; }
		elseif($tindakan == 'Pelaksana' && $status_laksana == '0' && $status_sah == '1') { echo "Rekod sedang menunggu <b><font color=yellow>Tindakan Pelaksana</font></b>."; }
	 elseif($status_mohon_ujian == '1') { echo "Permohonan Ujian telah dibuat ke eLIMS. Sila semak status semasa di bawah."; } 
	 		  elseif($status_mohon_sebutharga == '1'  ) { echo "Permohonan Sebut Harga telah dibuat ke eLIMS. Sila semak status semasa di bawah."; } 

			else {}
		 } else {
			 
			 if($tindakan == 'Pengguna' && $status_sah == '0') { echo "Rekod sedang menunggu <b><font color=yellow>Tindakan Pengguna</font></b>."; }
	 elseif($status_mohon_ujian == '1') { echo "Permohonan Ujian telah dibuat ke eLIMS. Sila semak status semasa di bawah."; } 
	 		  elseif($status_mohon_sebutharga == '1'  ) { echo "Permohonan Sebut Harga telah dibuat ke eLIMS. Sila semak status semasa di bawah."; } 

			else {}
			 
		 }
			?>
			
	<a href="<?php echo $urlreturn; ?>" class="btn btn-sm btn-warning float-right"> 
        <i class="fas fa-arrow-left text-black"></i> <font color=black>Senarai</font>
    </a>
	<span class="float-right mr-2">
        <?php renderModuleRoleSwitcher((int) $moduleid); ?>
    </span>
	
    </div>
</div> 
    </div>
</div> 






<div class="row">
<div class="col-md-12">
							
							
<div class="accordion" id="accordion">


<!--- TAB PELANGGAN BERMULA --->
<?php //if($application_id != '3') { ?>
<div class="card">
  <div class="card-header" id="heading1">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse1" aria-expanded="true" aria-controls="collapse1">
        Maklumat Pelanggan
      </button>
    </h5>
</div>
<div id="collapse1" class="collapse <?= ($show == '') ? 'show' : ''; ?>" aria-labelledby="heading1" data-parent="#accordion">
<div class="card-body">

<?php 

if($id_tindakan == 'Pengguna' &&  $tindakansemasa == 'Pengguna') {
	
include 'tab_ujian/pelanggan_edit.php'; 
} else {
include 'tab_ujian/pelanggan.php'; 	
}
  

?>
</div>
</div>
</div>
<?php //} ?>
<!--- TAB PELANGGAN BERAKHIR --->

<!--- TAB PERMOHONAN BERMULA --->
<div class="card">
  <div class="card-header" id="heading2">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse2" aria-expanded="true" aria-controls="collapse2">
        Maklumat Permohonan (<font color=blue><?php echo $stride_id; ?></font>)
      </button>
    </h5>
</div>
<div id="collapse2" class="collapse <?= ($show == 'permohonan') ? 'show' : ''; ?>" aria-labelledby="heading2" data-parent="#accordion">

<div class="card-body">
<?php 

if( $id_tindakan == 'Pengguna' && $tindakansemasa == 'Pengguna') { 
	// if($id_tindakan == 'Pengesah' ) { ~~~untuk testing sahaja
include 'tab_ujian/permohonan_edit.php'; 
} else {
include 'tab_ujian/permohonan.php'; 	
}



?>
</div>

</div>
</div>
<!--- TAB PERMOHONAN BERAKHIR --->


<!--- TAB PERMOHONAN BERMULA --->
<div class="card">
  <div class="card-header" id="heading2">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseLampiran" aria-expanded="true" aria-controls="collapseLampiran">
        Senarai Lampiran
      </button>
    </h5>
</div>
<div id="collapseLampiran" class="collapse" aria-labelledby="headingLampiran" data-parent="#accordion">
<div class="card-body">
<?php include 'tab_ujian/lampiran.php'; ?>
</div>
</div>
</div>
<!--- TAB PERMOHONAN BERAKHIR --->


<?php if($jenis_permohonan != 'Ujian Tender') { ?>
<!--- TAB PENGESAH BERMULA --->
<?php if($id_tindakan == 'Pengesah' && $tindakansemasa == 'Pengesah'  && $status_selesai != '99') { ?>
<div class="card">
  <div class="card-header" id="heading2a">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse2a" aria-expanded="true" aria-controls="collapse2a">
        Tindakan Pengesah
      </button>
    </h5>
</div>
<div id="collapse2a" class="collapse <?= ($show == 'pengesah') ? 'show' : ''; ?>" aria-labelledby="heading2a" data-parent="#accordion">
<div class="card-body">
<?php include 'tab_ujian/pengesah.php'; ?>
</div>
</div>
</div>
<?php } ?>
<!--- TAB PENGESAH BERAKHIR --->


<!--- TAB PELAKSANA BERMULA --->
<?php if($id_tindakan == 'Pelaksana' && $tindakansemasa == 'Pelaksana' && $status_selesai != '99') { ?>
<div class="card">
  <div class="card-header" id="heading2b">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse2b" aria-expanded="true" aria-controls="collapse2b">
        Tindakan Pelaksana
      </button>
    </h5>
</div>
<div id="collapse2b" class="collapse <?= ($show == 'pelaksana') ? 'show' : ''; ?>" aria-labelledby="heading2b" data-parent="#accordion">
<div class="card-body">
<?php include 'tab_ujian/pelaksana.php'; ?>
</div>
</div>
</div>
<?php } ?>
<!--- TAB PELAKSANA BERAKHIR --->
<?php } ?>






<?php if($application_id != '2') { ?>
<!--- TAB SEBUT HARGA BERMULA --->
<div class="card">
  <div class="card-header" id="heading3">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse3" aria-expanded="true" aria-controls="collapse3">
        Senarai Sebut Harga
      </button>
    </h5>
</div>
<div id="collapse3" class="collapse <?= ($show == 'sebutharga') ? 'show' : ''; ?>" aria-labelledby="heading3" data-parent="#accordion">
<div class="card-body">
<?php if($status_mohon_sebutharga == '1') { 
	include 'tab_ujian/sebutharga.php'; }
	else { echo "<center>Tiada paparan berkaitan di halaman ini.</center>"; }
?>
</div>
</div>
</div>
<!--- TAB SEBUT HARGA BERAKHIR --->
<?php } ?>


<!--- TAB KEPUTUSAN UJIAN BERMULA --->
<div class="card">
  <div class="card-header" id="heading4">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse4" aria-expanded="true" aria-controls="collapse4">
        Senarai Keputusan Ujian
      </button>
    </h5>
</div>
<div id="collapse4" class="collapse <?= ($show == 'ujian') ? 'show' : ''; ?>" aria-labelledby="heading4" data-parent="#accordion">
<div class="card-body">
<?php if($status_mohon_ujian == '1') {
	include 'tab_ujian/ujian.php'; }
	else { echo "<center>Tiada paparan berkaitan di halaman ini.</center>"; }
?>
</div>
</div>
</div>
<!--- TAB KEPUTUSAN UJIAN BERAKHIR --->


<div class="card">
  <div class="card-header" id="heading5">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse5" aria-expanded="true" aria-controls="collapse5">
        Status Rekod
      </button>
    </h5>
</div>
<div id="collapse5" class="collapse <?= ($show == 'status') ? 'show' : ''; ?>" aria-labelledby="heading5" data-parent="#accordion">
<div class="card-body">

<?php if($status_selesai == '1') { ?>
<div class="form-row">
<div class="form-group col-md-6">
<label><strong>Status Rekod</strong></label>
<input type="text" class="form-control" value="SELESAI" readonly>
</div>
</div>
<?php } elseif($status_selesai == '99') { ?>
<div class="form-row">
<div class="form-group col-md-6">
<label><strong>Status Rekod</strong></label>
<input type="text" class="form-control" value="BATAL" readonly>
</div>
</div>
<?php } else { ?>

 <form action="proses/proses_modul_ujian.php" method="POST" >
 <div class="form-row">
<div class="form-group col-md-6">
<label><strong>Status Rekod</strong></label>
<input type="text" class="form-control" value="SEDANG DIPROSES" readonly>
</div>
</div>
 <div class="form-row">
<div class="form-group col-md-6">
<label><strong>Kemaskini Status</strong></label>
<select class="form-control" name="status" required>
<option value=""></option>
<option value="1">SELESAI</option>
<option value="99">BATAL</option>
</select>
</div>
</div>
<input type="hidden" name="stride_id" value="<?= htmlspecialchars($stride_id); ?>">
<input type="hidden" name="tugasan" value="STATUS_REKOD">

<!-- Submit Button -->
<div class="text-left">
<button type="submit" class="btn btn-primary mt-3">Kemaskini Status</button>
</div>	
</form>
<?php } ?>
</div>
</div>
</div>



<!--- TAB REKOD KUIRI BERMULA --->
<div class="card">
  <div class="card-header" id="heading6">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse6" aria-expanded="true" aria-controls="collapse6">
        Rekod Kuiri
      </button>
    </h5>
</div>
<div id="collapse6" class="collapse <?= ($show == 'kuiri') ? 'show' : ''; ?>" aria-labelledby="heading6" data-parent="#accordion">
<div class="card-body">
<?php include 'tab_ujian/kuiri.php'; ?>
</div>
</div>
</div>
<!--- TAB REKOD KUIRI BERAKHIR --->

<!--- TAB LOG AKTIVITI BERMULA --->
<div class="card">
  <div class="card-header" id="heading7">
    <h5 class="mb-0">
      <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse7" aria-expanded="true" aria-controls="collapse7">
        Log Aktiviti
      </button>
    </h5>
</div>
<div id="collapse7" class="collapse <?= ($show == 'log') ? 'show' : ''; ?>" aria-labelledby="heading7" data-parent="#accordion">
<div class="card-body">
<?php include 'tab_ujian/log.php'; ?>
</div>
</div>
</div>
<!--- TAB LOG AKTIVITI BERAKHIR --->



</div>
<!--- accordion end here -->

    </div>
</div>

</section>



    <!-- ================== GLOBAL SCRIPTS ================== -->
    <script src="assets/vendor/jquery/dist/jquery.min.js"></script>
    <script src="assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/vendor/metismenu/dist/metisMenu.js"></script>
    <script src="assets/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.concat.min.js"></script>
    <script src="assets/js/global/app.js"></script>
	
	<!-- Bootstrap Datepicker CSS/JS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/css/bootstrap-datepicker.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/js/bootstrap-datepicker.min.js"></script>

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
	 $('#tarikh_permohonan').datepicker('update', formattedToday);
});
</script>
</div>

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
<?php include 'include/footer.php'; ?>

</body>
</html>
