<?php

session_start();

include 'include/protected.php';

include 'functions/functions.php';
require 'config/db.php'; // Ensure database connection

require_once 'config/config.php';       // Loads ENCRYPTION_KEY
require_once 'classes/encryptor.php';     // Loads Encryptor class

require 'include/roles.php'; // ada isBPSPT()
$conn = getDbConnection();

$encryptor = new Encryptor(ENCRYPTION_KEY);

$user_bahagian = $_SESSION['user_bahagian'];
$user_id = $_SESSION['user_id'];

if (!hasModuleAccess(13)) {
    header('Location: dashboard.php');
    exit;
}

$today = date('Y-m-d');

// Step 1: Get the user's role_id for module 12
$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = '13'");
$stmt->bind_param("i", $user_id );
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
	$id_tindakan = $role['name']; }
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

</style>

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
  <h1 class="mb-0">Pengurusan Kewangan</h1>

  <a href="dashboard.php" class="btn btn-secondary">
    <i class="fas fa-arrow-left text-white mr-1"></i> 
    <span class="text-white">Kembali ke Dashboard</span>
  </a>
</div>

    <div class="card-body">
        <div class="table-responsive">
            <table id="senarai-sebutharga-table" class="table table-striped table-bordered" style="width:100%">
                <thead>
                    <tr>
                        <th><center>No.</center></th> 
						<th><center>STRIDE ID</center></th>
                        <th><center>Nama Pelanggan<br>(Kod Penender)</center></th>
						<!--<th><center>Kod Penender</center></th>-->
                        <th><center>Tajuk</center></th>
						 <th><center>Papar Sebut Harga</center></th>
						 <th><center>Rujukan Bayaran</center></th>
                        <th><center>Jumlah</center></th>
						<th><center>Status</center></th>
						
                        <th class="no-sort"><center>Tindakan</center></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
					
					$no = 1;

                    $result = $conn->query("SELECT c.id main_id, c.portal_id, c.quotation_reference, a.applicant_id , 
										a.application_id, c.quotation_amount, c.status_quotation, c.status_pembayaran,
										c.final_quotation_filename, b.rujukan_bayaran, b.dokumen,  
										a.tajuk, a.rujukan_penender, c.id_pembayaran, 'UJIAN' kategori_permohonan,
										c.quotation_expired_date as expired
										FROM permohonan_ujian a, senarai_sebut_harga c 
										left join rekod_bayaran b
										on c.id_pembayaran = b.id
										WHERE a.stride_id = c.portal_id
										AND c.status_quotation = 'Approved'
										AND c.new_revised_quotation_reference IS NULL
										
										UNION
										
										SELECT c.id main_id, c.portal_id, c.quotation_reference, a.applicant_id , 
										'4' as application_id, c.quotation_amount, c.status_quotation, c.status_pembayaran,
										c.final_quotation_filename, b.rujukan_bayaran, b.dokumen, d.info_tajuk as tajuk, 
										'' as rujukan_penender, c.id_pembayaran, 'LAIN-LAIN' kategori_permohonan,
										c.quotation_expired_date as expired
										FROM permohonan_lain_lain a, pll_permohonan d, senarai_sebut_harga c 
										left join rekod_bayaran b
										on c.id_pembayaran = b.id
										WHERE a.stride_id = c.portal_id
										AND a.stride_id = d.stride_id
										AND c.status_quotation = 'Approved'
										AND c.new_revised_quotation_reference IS NULL
										
										ORDER BY main_id DESC");
                    while ($row = $result->fetch_assoc()) {
						
						
$stmt = $conn->prepare("SELECT name, email from applicants where id = ?");
$stmt->bind_param("i", $row['applicant_id'] );
$stmt->execute();
$result2 = $stmt->get_result();
$row2 = $result2->fetch_assoc();
$stmt->close();

if ($row2) {
    $name = $row2['name'];
	$email = $row2['email'];
	
}	

if($row['application_id'] == '1') { $jenis_permohonan = "Ujian Berbayar"; $name = $name;  }
elseif($row['application_id'] == '2') { $jenis_permohonan = "Ujian Tidak Berbayar"; $name = $name; }
elseif($row['application_id'] == '3') { $jenis_permohonan = "Ujian Tender"; $name = '*********'; }
else { $jenis_permohonan = "Permohonan Lain-Lain"; $name = $name; }

if($row['status_pembayaran'] == 'PAID') { $status_bayar = "<font color='green'>SELESAI BAYAR</font>"; }
if($row['status_pembayaran'] == 'UNPAID') { $status_bayar = "<font color='red'>BELUM BAYAR</font>"; }

if($row['rujukan_penender'] == '') {
$rujuk_penender = 'Tidak Berkaitan';
} else { $rujuk_penender = $row['rujukan_penender'] ; }	
                        echo "<tr>
                            <td>" . $no. "</td>
							<td>" .$row['portal_id'] . "</td>
							<td>" . htmlspecialchars($name) . "<br>(". $rujuk_penender.")</td>
							
                            <td>" . htmlspecialchars($row['tajuk']) . "</td>
                           
                            <td><center>";
							
							 if (!empty($row['final_quotation_filename'])) {
        $file = urlencode($row['final_quotation_filename']);
        echo "<a href='pdf_viewer.php?file={$file}' target='_blank' class='btn btn-sm btn-outline-primary'>"
           . htmlspecialchars($row['quotation_reference']) .
           "</a>";
    } else {
        echo '<span class="text-muted"><i class="fas fa-hourglass-half"></i></span>';
    }
	//$row['rujukan_bayaran']
							echo "</center></td>
							 
							 
							 <td><center>
							 <a href='kewangan/". $row['dokumen'] ."' target='_blank'><i class='fa-solid fa-download'></i> Papar</a></center></td>
							<td><center>RM ". $row['quotation_amount'] ."</center></td>
							  <td><center>$status_bayar</center></td>
                            <td>";
							
							if($row['status_pembayaran'] == 'PAID') { echo '<center><i class="fa-solid fa-ban"></i></center>'; }
						//	else if($row['status_pembayaran'] == 'UNPAID' && $row['expired'] != '' && ($row['expired'] <= $today) ) 
						//	{ echo "<center><font color=red>Expired<br>(".$row['expired'].")</font></center>"; }
							else { ?> 
                              <center><a href="#" 
   data-toggle="modal" 
   data-target="#modalPengesahan"
   data-stride-id="<?= $row['portal_id']; ?>"
   data-jumlah="<?= $row['quotation_amount']; ?>"
   data-sebutharga="<?= $row['quotation_reference']; ?>"
   data-ordertype="<?= $jenis_permohonan; ?>"
   data-ordercat="<?= $row['kategori_permohonan']; ?>" >
   <i class="fas fa-check-circle text-success"></i> Sahkan Bayaran 
</a></center>
<?php 
								
							}
                            
							echo "</td>
                        </tr>"; 
						
						$no++;
                    }
                    ?>
                </tbody>
            </table>
			<!-- Modal for Pengesahan -->


        </div>
    </div>
</div>

<!-- Modal Mohon Sebut Harga -->




							
							
						</div>
									
					</div>
					

				
					
																</section>
																<!--END PAGE CONTENT -->
															</div>
															
														</div></div>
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
										
												
												<!-- Initialize DataTable -->
<script>
    $(document).ready(function () {
        $('#senarai-sebutharga-table').DataTable({
            "pageLength": 25,
            "lengthChange": true,
            "ordering": true,
            "columnDefs": [{ "orderable": false, "targets": 4 }]
        });
    });
</script>	
										
<!-- Modal: Pengesahan Pembayaran -->
<div class="modal fade" id="modalPengesahan" tabindex="-1" role="dialog" aria-labelledby="modalPengesahanLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form action="proses/proses_pengesahan_pembayaran.php" method="POST" enctype="multipart/form-data">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Kemaskini Status Pembayaran</h5> 
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
		
			<?php $csrf_token = generateCSRFToken(); ?>
	<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
	
          <input type="hidden" name="stride_id" id="modal_stride_id">
          <input type="hidden" name="jumlah" id="modal_jumlah">
		  <input type="hidden" name="sebutharga" id="modal_sebutharga">
		  <input type="hidden" name="ordertype" id="modal_ordertype"> 
		  <input type="hidden" name="ordercat" id="modal_ordercat">

          <div class="form-group">
            <label>Status Pembayaran:</label>
            <select name="status" class="form-control" required>
              <option value="">Sila Pilih</option>
              <option value="PAID">Pembayaran Telah Diterima</option>
            </select>
          </div>

          <div class="form-group">
            <label>Rujukan Bayaran:</label>
            <input type="text" name="rujukan_bayaran" class="form-control" required>
          </div>

         <div class="form-group">
    <label>Muat Naik Dokumen Bayaran:</label>
    <input type="file" name="dokumen" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png" required>
    <small><font color=blue>Hanya format PDF, JPG, dan PNG sahaja diterima.</font></small>
</div>

 
          <div class="form-group">
            <label>Catatan:</label>
            <textarea name="catatan" class="form-control" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Simpan</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </form>
  </div>
</div>


<script>
// Set modal values when icon clicked
$(document).on('click', '[data-target="#modalPengesahan"]', function () {
  const strideId = $(this).data('stride-id');
  const jumlah = $(this).data('jumlah');
   const sebutharga = $(this).data('sebutharga');
   const ordertype = $(this).data('ordertype');
   const ordercat = $(this).data('ordercat');
   
  $('#modal_stride_id').val(strideId);
  $('#modal_jumlah').val(jumlah);
  $('#modal_sebutharga').val(sebutharga);
  $('#modal_ordertype').val(ordertype);
    $('#modal_ordercat').val(ordercat);

});
</script>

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
