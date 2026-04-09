<?php
session_start();
require 'include/protected.php';
require 'config/db.php';

$conn = getDbConnection();

// Fetch Users with Bahagian & Unit Names
$query = "SELECT u.id, u.name, u.username, b.nama AS bahagian, un.nama AS unit 
          FROM users u
          LEFT JOIN lookup_bahagian_pengguna b ON u.bahagian = b.id
          LEFT JOIN lookup_unit_pengguna un ON u.unit = un.id
          ORDER BY u.name ASC";
$result_users = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Daftar Pengguna</title>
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
    <div id="app">
        <div class="header-wrapper">
            <?php include 'include/header-top.html'; ?>
            <?php include 'include/header-bottom.html'; ?>
        </div>
	<div class="content-wrapper">
			<div class="content container">
				<!--START PAGE HEADER -->
			
				<!--END PAGE HEADER -->
				<!--START PAGE CONTENT -->
				<section class="page-content">
					<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
<?php endif; ?>
       <div class="row">
						<div class="col-lg-12 col-xl-12">
							<div class="card">
								<div class="card-header"><!--Recent Transactions --><h1>Pengurusan Pengguna</h1>
									 <a href="register_user.php" class="btn btn-info">
                <i class="fas fa-user-plus" style="color:white"></i> <font color=white>Daftar Pengguna</font>
            </a>
								</div>
								
							
		
		
								<div class="card-body">
									<div class="table-responsive">			
									
        <table id="usersTable" class="table table-striped table-bordered" style="width:100%">
		
            <thead>
                <tr>
                    <th>Nama</th>
					<th>Username</th>
                    <th>Bahagian</th>
                    <th>Unit</th>
                    <th style="width: 150px;">Tindakan</th>
                </tr>
            </thead>
            
                <?php while ($user = $result_users->fetch_assoc()) { ?>
                    <tr>
                        <td><?= htmlspecialchars($user['name']); ?></td>
						<td><?= htmlspecialchars($user['username']); ?></td>
                        <td><?= htmlspecialchars($user['bahagian']); ?></td>
                        <td><?= htmlspecialchars($user['unit']); ?></td>
                     <td class="d-flex gap-2">
    <a href="edit_user.php?id=<?= $user['id']; ?>" class="btn btn-info btn-sm d-flex align-items-center">
        <i class="fas fa-eye me-1 text-white"></i> Lihat
    </a>&nbsp;&nbsp;
    <a href="reset_password.php?id=<?= $user['id']; ?>" class="btn btn-primary btn-sm d-flex align-items-center"
       onclick="return confirm('Reset katalaluan pengguna ini?');">
        <i class="fas fa-key me-1 text-white"></i> Reset
    </a>
</td>
                    </tr>
                <?php } ?>
           
        </table>

</div></div></div></div></div>
    <!-- jQuery, Bootstrap & DataTables JS -->
</section>

	  </div>
</div>

</div>
	    <!-- jQuery (Required for DataTables) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

	<script src="assets/vendor/datatables.net/js/jquery.dataTables.js"></script>
<script src="assets/vendor/datatables.net-bs4/js/dataTables.bootstrap4.js"></script>

    <script>
        $(document).ready(function () {
            $('#usersTable').DataTable({
                "pageLength": 10,
                "ordering": false,
                "searching": true, // Enable search bar
                "lengthChange": true, // Allow changing number of rows displayed
                "language": {
                    "search": "Cari Pengguna:", // Custom search label
                    "lengthMenu": "Tunjuk _MENU_ rekod setiap halaman"
                }
            });
        });
    </script>
	
	
</body>
</html>
