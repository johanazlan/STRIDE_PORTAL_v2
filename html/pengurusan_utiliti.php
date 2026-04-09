<?php
session_start();
require 'include/protected.php';
require 'config/db.php';
require 'functions/functions.php'; 

$conn = getDbConnection();


if (!isset($_GET['show'])) { $show = ''; }
else { $show = $_GET['show']; }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Pengurusan Utiliti</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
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
        

        /* Align "Daftar Pengguna" button to the right */
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
	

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
        <div class="header-wrapper">
			<?php include 'include/header-top.php'; ?>
			<?php include 'include/header-bottom.php'; ?>
        </div>
	<div class="content-wrapper">
			<div class="content container">
				<!--START PAGE HEADER -->
			
				<!--END PAGE HEADER -->
				<!--START PAGE CONTENT -->
				
<div class="row">
<div class="col-md-12">
<div class="accordion" id="accordion">


<?php $csrf_token = generateCSRFToken(); ?>
<!--- TAB REKOD Bahagian Pengguna BERMULA --->
<?php require 'tab_utiliti/bahagian.php'; ?>
<!--- TAB REKOD Bahagian Pengguna BERAKHIR --->

<!--- TAB REKOD Unit Pengguna BERMULA --->
<?php require 'tab_utiliti/unit.php'; ?>
<!--- TAB REKOD Unit Pengguna BERAKHIR --->

<!--- TAB REKOD Pegawai Penyelidik BERMULA --->
<?php require 'tab_utiliti/pegawai_penyelidik.php'; ?>
<!--- TAB REKOD Pegawai Penyelidik BERAKHIR --->

<!--- TAB REKOD Jenis Permohonan Lain2 BERMULA --->
<?php require 'tab_utiliti/perkhidmatan.php'; ?>
<!--- TAB REKOD Jenis Permohonan Lain2 BERAKHIR --->

<!--- TAB REKOD Jenis Ujian dan TAT BERMULA --->
<?php require 'tab_utiliti/ujian.php'; ?>
<!--- TAB REKOD Jenis Ujian dan TAT BERAKHIR --->
 

<!--- TAB REKOD Jenis Ujian dan TAT BERMULA ---> 
<?php require 'tab_utiliti/harga_perkhidmatan.php'; ?>
<!--- TAB REKOD Jenis Ujian dan TAT BERAKHIR --->

<!--- TAB AKSES SISTEM Bermula---> 
<?php require 'tab_utiliti/akses_sistem.php'; ?> 
<!--- TAB AKSES SISTEM BERAKHIR --->

<!--- TAB REKOD Jenis Ujian dan TAT BERMULA ---> 
<?php require 'tab_utiliti/email_template.php'; ?>
<!--- TAB REKOD Jenis Ujian dan TAT BERAKHIR --->

</div>
<!--- accordion end here -->
</div>
</div>
				

	  </div>
</div>

</div>
	    <!-- jQuery (Required for DataTables) -->
 <script src="assets/vendor/jquery/dist/jquery.min.js"></script>
    <script src="assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/vendor/metismenu/dist/metisMenu.js"></script>
    <script src="assets/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.concat.min.js"></script>
    <script src="assets/js/global/app.js"></script>
	

<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function () {
    $('#bahagianTable').DataTable({
        autoWidth: false
    });
});

$(document).ready(function () {
    $('#unitTable').DataTable({
        autoWidth: false
    });
});

$(document).ready(function () {
    $('#pegawaiPenyelidikTable').DataTable({
        autoWidth: false
    });
});

$(document).ready(function () {
    $('#perkhidmatanTable').DataTable({
        autoWidth: false
    });
});

document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".pegawai-penyelidik-form").forEach(form => {
        const bahagianSelect = form.querySelector(".bahagian-select");
        const unitSelect = form.querySelector(".unit-select");
        if (!bahagianSelect || !unitSelect) {
            return;
        }

        const filterUnits = () => {
            const selectedBahagian = bahagianSelect.value;
            Array.from(unitSelect.options).forEach((option, index) => {
                if (index === 0) {
                    option.hidden = false;
                    return;
                }

                const matchesBahagian = option.getAttribute("data-bahagian-id") === selectedBahagian;
                option.hidden = !matchesBahagian;

                if (!matchesBahagian && option.selected) {
                    unitSelect.value = "";
                }
            });
        };

        bahagianSelect.addEventListener("change", filterUnits);
        filterUnits();
    });
});
</script>


	
	<?php include 'include/footer.php'; ?>
</body>
</html>
