<?php

session_start();

include 'include/protected.php';
require_once 'config/config.php';       // Loads ENCRYPTION_KEY
require_once 'classes/encryptor.php';     // Loads Encryptor class
include 'functions/functions.php';
require 'include/roles.php'; // ada isBPSPT()
$encryptor = new Encryptor(ENCRYPTION_KEY);

if (!hasModuleAccess(8)) {
    header('Location: dashboard.php');
    exit;
}

requireSpecialRole('BPSPT'); 

require 'config/db.php';
$conn = getDbConnection();

$user_id = $_SESSION['user_id'];
$user_bahagian = $_SESSION['user_bahagian'];
$id_tindakan = '';
$role_id = '';


// Step 1: Get the user's role_id for module 12
$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = 8");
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
  <h1 class="mb-0">Pengurusan Rekod Sebut Harga BPSPT</h1>

  <div class="ml-auto d-flex">


    <a href="dashboard.php" class="btn btn-secondary">
      <i class="fas fa-arrow-left text-white mr-1"></i> 
      <span class="text-white">Kembali ke Dashboard</span>
    </a>
  </div>
</div>

    <div class="card-body">
	<?php
$query = "SELECT sh.id idsebutharga, sh.quotation_reference, sh.new_revised_quotation_reference, 
sh.quotation_amount, sh.quotation_date, sh.portal_id,
sh.status_quotation, sh.quotation_filename,sh.final_quotation_filename, 
sh.action_status, sh.quotation_attachment
FROM senarai_sebut_harga sh
WHERE sh.action_status IN ('BPSPT', 'Selesai') ORDER by sh.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
?>

        <div class="table-responsive"> 
            <table id="senarai-sebutharga-table" class="table table-striped table-bordered" style="width:100%">
                <thead>
                     <tr>
                <th style="width:5%">#</th>
				<th style="width:15%">STRIDE ID</th>
                <th style="width:10%">Rujukan Sebutharga</th>
                <th style="width:10%">Jumlah (RM)</th>
                <th style="width:15%">Tarikh</th>
                <th style="width:10%">Status Sebutharga</th>
				  <th style="width:10%">Status Tindakan</th>
                <th style="width:10%">Lampiran</th>
				<th style="width:10%">Tindakan</th> 
            </tr>
                </thead>
                <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php $no = 1; 
                while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no; ?></td><!-- new_revised_quotation_reference -->
						 <td><?= htmlspecialchars($row['portal_id'] ?? $stride_id); ?></td>
                        <td><?= htmlspecialchars($row['quotation_reference'] ?? $stride_id); ?></td>
                        <td><?= ($row['quotation_amount'] !== null) ? number_format($row['quotation_amount'], 2) : '<center><i class="fas fa-hourglass-half text-muted"></i></center>' ?></td>
                        <td><?= !empty($row['quotation_date']) ? date('d-m-Y', strtotime($row['quotation_date'])) : '<center><i class="fas fa-hourglass-half text-muted"></i></center>' ?></td>
                        <td>
                            <?php
                            if($row['status_quotation'] == 'Approved') {
                            echo "<span class='badge badge-success'>".$row['status_quotation']."</span>";
							}
							else {
							 echo "<span class='badge badge-danger'>".$row['status_quotation']."</span>";	
							}
							?>
                        </td>
						<td><center>
						<?= $row['action_status'] ?? '<center><i class="fas fa-hourglass-half text-muted"></i></center>'; ?>
						  </center></td>
						<td>
                        
                            <?php if (!empty($row['final_quotation_filename'])): ?>
							<a href="pdf_viewer.php?file=<?= urlencode($row['final_quotation_filename']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">Sebut Harga Rasmi</a>
                             <?php elseif (!empty($row['quotation_filename'])): ?>
                                <a href="pdf_viewer.php?file=<?= urlencode($row['quotation_filename']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">Sebut Harga Draf</a>
                            <?php else: ?>
                                <center><i class="fas fa-hourglass-half text-muted"></i></center> 
                            <?php endif; ?> 
							
							<?php if (!empty($row['quotation_attachment'])): ?>
						  <a href="xlsx_viewer.php?file=<?= urlencode($row['quotation_attachment']); ?>" target="_blank"
							 class="btn btn-sm btn-outline-primary">Lampiran XLSX</a>
						<?php endif; ?>
                        </td>
						<td>
<?php
$modalId = 'modalTindakan_' . $row['idsebutharga'];
$action_status = $row['action_status'] ?? '';
//if (in_array($action_status, ['Unit', 'Pengarah', 'BPSPT'])) {
if (in_array($action_status, ['Unit', 'Pengarah', 'BPSPT'], true) && isBPSPT()) {
    // Set modal title and options based on action_status
    if ($action_status == 'Unit') {
        $modalTitle = 'Untuk Tindakan Ketua Unit';
        $dropdown = [
            'Pengarah' => 'Disemak',
            'Revised' => 'Perlu Pindaan'
        ];
    } elseif ($action_status == 'Pengarah') {
        $modalTitle = 'Untuk Tindakan Pengarah Bahagian';
        $dropdown = [
            'BPSPT' => 'Disokong',
            'Revised' => 'Perlu Pindaan'
        ];
    } elseif ($action_status == 'BPSPT') {
        $modalTitle = 'Untuk Tindakan BPSPT';
        $dropdown = [
            'Selesai' => 'Disahkan', 
            'Revised' => 'Perlu Pindaan'
        ];
    }
    ?>
    <!-- Tindakan Button -->
    <button class="btn btn-sm btn-info" data-toggle="modal" data-target="#<?= $modalId ?>">
        Tindakan
    </button>
    <!-- Modal -->
    <div class="modal fade" id="<?= $modalId ?>" tabindex="-1" role="dialog" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <form method="POST" action="proses/proses_tindakan_sebutharga_bspt.php">
          
          
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title"><?= $modalTitle ?></h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span> 
              </button>
            </div>
            <div class="modal-body">
              <div class="form-group">
                <label>Status Sebut Harga</label>
				 <input type="hidden" name="id" value="<?= $row['idsebutharga'] ?>">
				 <input type="hidden" name="portal_id" value="<?= htmlspecialchars($row['portal_id'] ?? $stride_id) ?>">
                <select name="action_status" class="form-control" required>
                  <?php foreach($dropdown as $value => $label): ?>
                    <option value="<?= $value ?>"><?= $label ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label>Catatan (Jika Ada)</label>
                <textarea name="catatan" class="form-control"></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-primary">Hantar</button>
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
          </div>
        </form>
      </div>
    </div>
    <?php
} else {
    echo '<center><i class="fa-solid fa-ban"></i></center>';
	
	
}
?>
</td>

                    </tr>
                <?php $no++; endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center text-muted">Tiada sebut harga direkodkan untuk pengesahan BPSPT ini.</td>
                </tr>
            <?php endif; ?>
			
        </tbody>
            </table>


        </div>
    </div>
</div>

					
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





<script>
$('#modalPengesahan').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var id = button.data('id');
    var tender = button.data('tender');
    var elims = button.data('elims');

    var modal = $(this);
    modal.find('#pengesahan_id').val(id);
    modal.find('#rujukan_tender').val(tender);
    modal.find('#rujukan_elims').val(elims);
});
</script>
					
					


<div class="modal fade" id="modalPengesahanBahagian" tabindex="-1" role="dialog" aria-labelledby="modalPengesahanBahagianLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form action="proses/proses_pengesahan_bahagian.php" method="POST">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Pengesahan Bahagian & Unit</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="id_pengesahan_bahagian">



          <div class="form-group">
            <label>Pilih Bahagian</label>
            <select name="id_bahagian" id="id_bahagian" class="form-control" required>
              <option value="">Sila pilih bahagian</option>
              <?php
              $res = $conn->query("SELECT id, nama FROM lookup_bahagian_pengguna ORDER BY nama ASC");
              while ($b = $res->fetch_assoc()) {
                  echo "<option value='{$b['id']}'>" . htmlspecialchars($b['nama']) . "</option>";
              }
              ?>
            </select>
          </div>

          <div class="form-group">
            <label>Pilih Unit</label>
            <select name="id_unit" id="id_unit" class="form-control" required>
              <option value="">Sila pilih unit</option>
            </select>
          </div>
		  
		  
          <div class="form-group">
            <label>Rujukan Tender</label>
            <input type="text" class="form-control" id="pengesahan_tender" readonly>
          </div>

        
		  
		  <div class="form-group">
    <label>Tajuk Permohonan</label>
    <input type="text" class="form-control" id="tajuk_pengesahan" readonly>
</div>

<div class="form-group">
    <label>Keterangan Permohonan</label>
    <textarea class="form-control" id="ujian_pengesahan" rows="3" readonly></textarea>
</div>

<div class="form-group">
    <label>Keterangan Sampel</label>
    <textarea class="form-control" id="sampel_pengesahan" rows="3" readonly></textarea>
</div>



        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Sahkan</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </form>
  </div>
</div>


<script>
$('#modalPengesahanBahagian').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    $('#id_pengesahan_bahagian').val(button.data('id'));
    $('#pengesahan_tender').val(button.data('tender'));

    $('#tajuk_pengesahan').val(button.data('tajuk'));
    $('#ujian_pengesahan').val(button.data('ujian'));
    $('#sampel_pengesahan').val(button.data('sampel'));
});


$('#id_bahagian').on('change', function () {
    var bahagianId = $(this).val();
    $('#id_unit').empty().append('<option value="">Memuatkan...</option>');
    $.ajax({
        url: 'ajax/get_unit_by_bahagian.php',
        method: 'GET',
        data: { id_bahagian: bahagianId },
        success: function (response) {
            var options = '<option value="">Sila pilih unit</option>';
            $.each(JSON.parse(response), function (i, unit) {
                options += `<option value="${unit.id}">${unit.nama}</option>`;
            });
            $('#id_unit').html(options);
        }
    });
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
