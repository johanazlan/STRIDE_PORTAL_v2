<?php
session_start();
require 'include/protected.php';
require 'config/db.php';
include 'functions/functions.php';

$conn = getDbConnection();

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

$kod_permohonan = clean_input($_POST['permohonan_id'] ?? '');
$tajuk_permohonan = clean_input($_POST['tajuk_permohonan'] ?? '-');
$kategori_pemohon = clean_input($_POST['kategori_pemohon'] ?? 'LUAR');
$status_bayaran = clean_input($_POST['status_bayaran'] ?? 'PERCUMA');

if($kategori_pemohon == 'LUAR') {
// Fetch Kategori Pelanggan
$query_pelanggan = "SELECT id, nama FROM lookup_kategori_pelanggan WHERE id IN (1,2, 3, 4, 5) ORDER BY nama ASC";
$result_pelanggan = $conn->query($query_pelanggan);
} ELSE {
$query_pelanggan = "SELECT id, nama FROM lookup_kategori_pelanggan WHERE id IN (6) ORDER BY nama ASC";
$result_pelanggan = $conn->query($query_pelanggan);	
}

$query_bahagian = "SELECT id, nama FROM lookup_bahagian_pengguna ORDER BY nama ASC";
$result_bahagian = $conn->query($query_bahagian);



$stmt = $conn->prepare("SELECT nama, kod, turn_around_time FROM lookup_jenis_perkhidmatan_lain WHERE id = ?");
$stmt->bind_param("i", $kod_permohonan );
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row) {
    $jenis_permohonan = $row['nama'];
	$kod_stride = $row['kod'];
	$tat_days = $row['turn_around_time'];
}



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
								<div class="card">
									<h5 class="card-header"><b>Borang Permohonan Teknikal <font color=blue><?php echo $jenis_permohonan; ?></font></b></h5>
									<div class="card-body">	
									
               <form id="teknikalForm" method="POST" action="proses/daftar_lainlain_pelanggan.php" enctype="multipart/form-data">
    <!-- Applicant Search -->
	<h5><b>Carian Rekod Pelanggan</b></h5>
 <div class="row mb-3">
        <div class="col-md-6">
            <label for="searchApplicant" class="form-label">Emel Didaftarkan di Portal</label><!--  / Company Reg. No / Email -->
            <input type="text" class="form-control" id="searchApplicant" placeholder="Masukkan Alamat Emel Pelanggan"> <!--  / SSM / Email -->
           
        </div>
        <div class="col-md-6 d-flex align-items-end">
            <button type="button" class="btn btn-info me-2" onclick="checkApplicant()">Semak Pemohon</button>&nbsp;&nbsp;
            <button type="button" class="btn btn-warning" onclick="resetSearch()">Reset Pencarian</button>
        </div>
    </div>
	 <div id="applicantResult"></div>

<br>
    <!-- Applicant Details -->
    <h5><b><font color=green>Maklumat Pelanggan</font></b></h5>
    <!-- Nama Pegawai & Kategori Pelanggan -->
<div class="row mt-3">
  <div class="col-md-6">
    <label for="name" class="form-label">
      <i class="fas fa-user text-primary mr-1"></i> Nama Pegawai Bertanggungjawab
    </label><font color='red' size='3px'><b>*</b></font>
    <input type="text" class="form-control" id="name" name="name" required>
  </div>


  <div class="col-md-6">
    <label for="applicant_type" class="form-label">
      <i class="fas fa-layer-group text-primary mr-1"></i> Kategori Pelanggan
    </label><font color='red' size='3px'><b>*</b></font>
    <select class="form-control" id="applicant_type" name="applicant_type" required>
      <option value=""></option>
      <?php while ($row = $result_pelanggan->fetch_assoc()) { ?>
        <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nama']); ?></option>
      <?php } ?>
    </select>
  </div>
</div>

<?php if($kategori_pemohon == 'DALAM') { ?>
<div class="row mt-3">
<div class="col-md-6">
  <label for="bahagian_id" class="form-label">
    <i class="fas fa-sitemap text-primary mr-1"></i> Bahagian
  </label><font color='red' size='3px'><b>*</b></font>
  <select class="form-control" id="bahagian_id" name="bahagian_id" required onchange="loadUnits(this.value)">
    <option value=""></option>
    <?php while ($bahagian = $result_bahagian->fetch_assoc()) { ?>
      <option value="<?= $bahagian['id']; ?>"><?= htmlspecialchars($bahagian['nama']); ?></option>
    <?php } ?>
  </select>
</div>

<div class="col-md-6">
  <label for="unit_id" class="form-label">
    <i class="fas fa-users text-primary mr-1"></i> Unit
  </label><font color='red' size='3px'><b>*</b></font>
  <select class="form-control" id="unit_id" name="unit_id" required>
    <option value=""></option>
  </select>
</div>
</div>
<?php } ?>



<!-- Company, Jawatan, Email, Telefon -->
<div class="row mt-3">

<?php if($kategori_pemohon == 'LUAR') { ?>
  <div class="col-md-6">
    <label for="company_name" class="form-label">
      <i class="fas fa-building text-primary mr-1"></i> Nama Syarikat / Jabatan / Agensi
    </label><font color='red' size='3px'><b>*</b></font>
    <input type="text" class="form-control" id="company_name" name="company_name" required>
  </div>
<?php } ?>


  <div class="col-md-6">
 
    <label for="jawatan" class="form-label">
      <i class="fas fa-id-badge text-primary mr-1"></i> Jawatan Pegawai 
    </label>
    <input type="text" class="form-control" id="jawatan" name="jawatan">
  </div>
  
    </div>

<div class="row mt-3">

  <div class="col-md-4">

    <label for="email" class="form-label">
      <i class="fas fa-envelope text-primary mr-1"></i> Email Rasmi
    </label><font color='red' size='3px'><b>*</b></font>
    <input type="email" class="form-control" id="email" name="email" required>
  </div>


  <div class="col-md-4">

    <label for="telephone" class="form-label">
      <i class="fas fa-phone text-primary mr-1"></i> Telefon Bimbit
    </label><font color='red' size='3px'><b>*</b></font>
    <input type="text" class="form-control" id="telephone" required name="telephone" >
  </div>



  <div class="col-md-4">

    <label for="telephone" class="form-label">
      <i class="fas fa-phone text-primary mr-1"></i> Telefon Pejabat
    </label>
    <input type="text" class="form-control" id="telephone_office"  maxlength="11" name="telephone_office">
  </div>
  </div>

<?php if($kategori_pemohon == 'LUAR') { ?>
<!-- Alamat -->
<div class="row mt-3">
  <div class="col-md-12">
    <label for="address" class="form-label">
      <i class="fas fa-map-marker-alt text-primary mr-1"></i> Alamat
    </label><font color='red' size='3px'><b>*</b></font>
    <textarea class="form-control" id="address" name="address" rows="2" required placeholder="Contoh: No. 123, Jalan Merdeka, 43000 Kajang, Selangor"></textarea>
  </div>
</div>
<?php } ?>


  
	
	
		
    <!-- Multi-File Upload Section -->
  

    <div class="mt-4">
	<input type="hidden" id="kod_permohonan" name="kod_permohonan" value="<?php echo $kod_permohonan; ?>">
	<input type="hidden" id="kod_stride" name="kod_stride" value="<?php echo $kod_stride; ?>">
	<input type="hidden" id="tajuk_permohonan" name="tajuk_permohonan" value="<?php echo $tajuk_permohonan; ?>">
			<input type="hidden" id="tat_days" name="tat_days" value="<?php echo $tat_days; ?>">

		<input type="hidden" id="kategori_pemohon" name="kategori_pemohon" value="<?php echo $kategori_pemohon; ?>">
<input type="hidden" id="status_bayaran" name="status_bayaran" value="<?php echo $status_bayaran; ?>">

	
        <button type="submit" class="btn btn-success">Daftar Rekod</button>
    </div>
</form>

<!-- Include Dropzone.js --> 



		</div>
			</div>
		</div>
					</section>		

				
					
																<!--END PAGE CONTENT -->
															</div>
															
														</div>
														<!-- END CONTENT WRAPPER -->
													
													</div></div>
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
	

														

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Bootstrap Datepicker CSS/JS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/css/bootstrap-datepicker.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/js/bootstrap-datepicker.min.js"></script>
	

</script>

												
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
	 $("#telephone_office").val("");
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
	 $('#tarikh_permohonan').datepicker('update', formattedToday);
});
</script>

<script>
function loadUnits(bahagianId) {
    if (bahagianId) {
        $.ajax({
            url: "ajax/get_units3.php",
            type: "POST",
            data: { bahagian_id: bahagianId },
            success: function(data) {
                $("#unit_id").html(data);
            },
            error: function() {
                $("#unit_id").html('<option value="">-- Ralat Memuat Unit --</option>');
            }
        });
    } else {
        $("#unit_id").html('<option value=""></option>');
    }
}
</script>


<?php include 'include/footer.php'; ?>
 

													</body>
													</html>
