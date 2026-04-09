<?php

session_start();

include 'include/protected.php';

require 'include/roles.php';

require_once 'config/config.php';       // Loads ENCRYPTION_KEY
require_once 'classes/encryptor.php';     // Loads Encryptor class
include 'functions/functions.php';

$encryptor = new Encryptor(ENCRYPTION_KEY);

if (!hasModuleAccess(12)) {
    header('Location: dashboard.php');
    exit;
}

require 'config/db.php';
$conn = getDbConnection();

$user_id = $_SESSION['user_id'];
$user_bahagian = $_SESSION['user_bahagian'];
$id_tindakan = '';
$role_id = '';


// Step 1: Get the user's role_id for module 12
$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = 12");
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
  <h1 class="mb-0">Pengurusan Permohonan Sebut Harga <?= $id_tindakan; ?></h1>

  <div class="ml-auto d-flex">
   <!-- BUTANG BAHARU -->
<?php if (isPA()): ?>
  <a href="#" class="btn btn-primary mr-2" data-toggle="modal" data-target="#mohonSebutHargaRingkasModal">
    <i class="fas fa-plus-circle text-white mr-1"></i>
    <span class="text-white">Mohon Sebut Harga</span> 
  </a>

  <!-- MODAL RINGKAS (INSERT REKOD AWAL) - RENDER HANYA UNTUK PA -->
  <div class="modal fade" id="mohonSebutHargaRingkasModal" tabindex="-1" role="dialog" aria-labelledby="mohonSebutHargaRingkasModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form action="proses/proses_daftar_surat.php" method="POST">
        <div class="modal-content"> 
          <div class="modal-header">
            <h5 class="modal-title">Mohon Sebut Harga (Daftar Surat) </h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>

          <div class="modal-body">
            <div class="form-group">
              <label>Tajuk Surat</label>
              <input type="text" name="test_title" class="form-control" required
                     style="text-transform: uppercase;"
                     oninput="this.value=this.value.toUpperCase();">
            </div>

            <div class="form-group">
              <label>Rujuk Tuan</label>
              <input type="text" name="rujuk_tuan" class="form-control" required>
            </div>

            <div class="form-group">
              <label>Tarikh Surat</label>
              <div class="input-group date" id="tarikhSuratGroup">
                <input type="text" name="tarikh_surat" class="form-control" placeholder="dd-mm-yyyy" required>
                <div class="input-group-append">
                  <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                </div>
              </div>
              <small class="text-muted">Format: dd-mm-yyyy</small>
            </div>
          </div>

          <div class="modal-footer">
            <button type="submit" class="btn btn-primary">Simpan & Teruskan</button>
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
          </div>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <!-- Bukan PA: tunjuk butang disabled + icon ban, tiada modal dirender -->
  <a href="#" class="btn btn-secondary mr-2 disabled" tabindex="-1" aria-disabled="true" title="Akses memerlukan peranan PA">
    <i class="fas fa-ban text-white mr-1"></i>
    <span class="text-white">Mohon Sebut Harga</span>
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
					<th><center>No.</center></th>
                        <th><center>Tarikh Mohon</center></th>
						<!-- <th><center>Rujukan Tender</center></th> -->
                        <th><center>Tajuk Permohonan (Rujukan eLIMS)</center></th>
                        <th><center>Lampiran Permohonan</center></th>
						<th><center>Bahagian / Unit</center></th>
                       
						<th><center>Status<br>Sebut Harga</center></th>
						<th><center>Status<br>Tindakan</center></th>
						<th><center>Papar<br>Sebut Harga</center></th>
                        <th><center>Tindakan</center></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
					$no = 1;
					
					$query_bahagian = "SELECT id, nama FROM lookup_bahagian_pengguna ORDER BY nama ASC";
					$result_bahagian = $conn->query($query_bahagian);
					
					$result = $conn->query("SELECT * FROM users WHERE id = '$user_id'");
					while ($row = $result->fetch_assoc()) {
					$officer_name =	$row['name'];
					$officer_email =	$row['email'];
					$officer_telephone =	$row['telephone'];
						
					}

                    $result = $conn->query("SELECT permohonan_sebutharga.*, 
					users.name, users.email, ssh.status_quotation, 
					ssh.quotation_reference, ssh.action_status, 
					ssh.id idsebutharga, ssh.quotation_attachment
					FROM permohonan_sebutharga
					JOIN users ON permohonan_sebutharga.user_id = users.id
					LEFT JOIN senarai_sebut_harga ssh ON permohonan_sebutharga.portal_id = ssh.portal_id
					WHERE permohonan_sebutharga.type = 'Tender'
					ORDER BY permohonan_sebutharga.id DESC");
					
                    while ($row = $result->fetch_assoc()) {
						
						$app_status = $row['approval_status'];
						
						
						$elims_stat = $row['status'];
						if($elims_stat == 'Pending OSC') { $elims_status = '<font color=red>Menunggu Kemaskini OSC</font>'  ?? '';}
						if($elims_stat == 'Pending Bahagian') { $elims_status = '<font color=red>Menunggu Maklumbalas Bahagian</font>'  ?? '';}
						if($elims_stat == 'Pending Unit') { $elims_status = '<font color=red>Menunggu Maklumbalas Unit</font>'  ?? '';}
						if($elims_stat == 'Submitted') { $elims_status = '<font color=orange>Menunggu Maklumbalas eLIMS</font>'  ?? '';  }
						if($elims_stat == 'Failed') { $elims_status = '<font color=red>Gagal Hantar ke eLIMS</font>'  ?? '' ;}
						if($elims_stat == 'Waiting') { $elims_status = '<font color=orange>Belum Hantar ke eLIMS</font>' ?? '';} 
						
						$status_quotation = $row['status_quotation']; 
						
						$action_status = $row['action_status'];
						
						if($action_status == '') { $action_status = ''; }
						else { $action_status = $row['action_status']; }
						
						$portal_id = $row['portal_id'];
						$senarai_sql = "SELECT quotation_reference, final_quotation_filename, quotation_filename, status_quotation
						FROM senarai_sebut_harga WHERE portal_id = ?";
						$stmt_senarai = $conn->prepare($senarai_sql);
						$stmt_senarai->bind_param("s", $portal_id);
						$stmt_senarai->execute();
						$senarai_result = $stmt_senarai->get_result();

						$senarai_output = '';
						while ($senarai = $senarai_result->fetch_assoc()) {
							if($senarai['status_quotation'] == 'Approved') {
							// $senarai_output .= "<a href='pdf_viewer.php?file=".urlencode($senarai['final_quotation_filename'])."' target='_blank' class='btn btn-sm btn-outline-primary'>Invois Sah</a><br>";
							
							if (!empty($senarai['final_quotation_filename'])) {
								$file = urlencode($senarai['final_quotation_filename']);
								$senarai_output .= "<a href='pdf_viewer.php?file={$file}' target='_blank' class='btn btn-sm btn-outline-primary'>Sebut Harga Rasmi</a><br>";
							}

							
							}
							else {
							//$senarai_output .= "<a href='pdf_viewer.php?file=".urlencode($senarai['quotation_filename'])."' target='_blank' class='btn btn-sm btn-outline-primary'>Invois Draft</a><br>";
							
							if (!empty($senarai['quotation_filename'])) {
								$file = urlencode($senarai['quotation_filename']);
								$senarai_output .= "<a href='pdf_viewer.php?file={$file}' target='_blank' class='btn btn-sm btn-outline-primary'>Sebut Harga Draf</a><br>";
							}
							
							}
						}
						$stmt_senarai->close(); 
						
						if($elims_stat == 'Received') { $elims_status = '<font color=green>Telah Terima Dari eLIMS</font>';}
						
						if($row['department'] != '') { $atau = '/'; } else { $atau = ''; }
						if($row['quotation_reference'] != '') { $sebelum = '('; $selepas = ')'; } else { $sebelum = ''; $selepas = ''; }
						
                        echo "<tr>
						 <td>" . $no. "</td>
                            <td>" . date("d-m-Y", strtotime($row['created_at'])) . "</td>
					<td>" . htmlspecialchars($row['test_title']) . " $sebelum".htmlspecialchars((string) ($row['quotation_reference'] ?? ''), ENT_QUOTES, 'UTF-8')."$selepas</td>
                          
						  
						  
						  <td><center>";
						  
						  if($row['attachment_filename'] != '') {
						  echo "<a href='/sebutharga/".$row['attachment_filename']."' target='_blank'>Muat Turun</a></center></td>"; } 
                            
					echo "<td>" . htmlspecialchars((string) ($row['department'] ?? ''), ENT_QUOTES, 'UTF-8') ." $atau". htmlspecialchars((string) ($row['unit'] ?? ''), ENT_QUOTES, 'UTF-8')."</td>";
							 
 							  
                            
							echo "</td>";
						
							echo "<td><center>". $elims_status . "</center></td>";
							echo "<td><center>". $action_status . "</center></td>";
							echo "<td><ul style='padding-left: 15px; margin-bottom: 0'>" . $senarai_output . "</ul></td>";
						echo "<td>";
						
						

if ($row['status'] === 'Pending OSC' && isOSC() ) {
    echo "<button 
      class='btn btn-sm btn-warning btnKemaskini'
      data-toggle='modal' data-target='#kemaskiniSebutHargaModal'
      data-id='{$row['id']}'
      data-test_title='".htmlspecialchars($row['test_title'])."'
      data-rujuk_tuan='".htmlspecialchars($row['rujuk_tuan'])."'
      data-tarikh_surat='".date('d-m-Y', strtotime($row['tarikh_surat'] ?? ''))."'
      data-rujukan_tender='{$row['tender_reference']}'
      data-test_request='{$row['test_request']}'
      data-sampel='{$row['test_sample']}'
      data-bahagian='{$row['department']}'
    >
      <i class='fas fa-edit '></i> Semakan OSC
    </button>";
} 

else if ($row['status'] === 'Pending Bahagian' && $id_tindakan == 'Pengesah') {
    echo "<button 
        class='btn btn-sm btn-info'
        data-toggle='modal' data-target='#modalPengesahanBahagian'
        data-id='{$row['id']}'
        data-tender='{$row['tender_reference']}'
        data-elims='{$row['quotation_reference']}'
        data-tajuk='" . htmlspecialchars($row['test_title'], ENT_QUOTES) . "'
        data-ujian='" . htmlspecialchars($row['test_request'] ?? '', ENT_QUOTES) . "'
        data-sampel='" . htmlspecialchars($row['test_sample'] ?? '', ENT_QUOTES) . "'
    >
        <i class='fas fa-user-check text-white'></i> Semakan Bahagian
    </button>";
} 

else if ($row['status'] === 'Pending Unit' && $id_tindakan == 'Pelaksana') {
    echo "<button 
        class='btn btn-sm btn-success'
        data-toggle='modal' data-target='#modalPengesahanUnit'
        data-ids='{$row['id']}'
        data-tenders='{$row['tender_reference']}'
		data-jilids='{$row['jilid']}'
        data-elimss='{$row['quotation_reference']}'
        data-tajuks='" . htmlspecialchars($row['test_title'], ENT_QUOTES) . "'
        data-ujians='" . htmlspecialchars($row['test_request'] ?? '', ENT_QUOTES) . "'
        data-sampels='" . htmlspecialchars($row['test_sample'] ?? '', ENT_QUOTES) . "'
    >
        <i class='fas fa-user-check text-white'></i> Semakan Unit
    </button>";
}


elseif ($row['status'] === 'Received' && ($action_status != 'BPSPT' && $action_status != 'Selesai' && $action_status != 'Revised') && ($id_tindakan == 'Pelaksana' || $id_tindakan == 'Pengesah' ) ) {

$modalId = 'modalTindakan_' . $row['idsebutharga'];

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
    } 
	elseif ($action_status == 'BPSPT' && isBPSPT() ) {
        $modalTitle = 'Untuk Tindakan BPSPT';
        $dropdown = [
            'Selesai' => 'Disahkan', 
            'Revised' => 'Perlu Pindaan'
        ];
    }
	
?>

<?php if($action_status == 'Unit' && $id_tindakan == 'Pelaksana') { ?>
    <!-- Tindakan Button -->
    <button class="btn btn-sm btn-secondary" data-toggle="modal" data-target="#<?= $modalId ?>">
        <i class='fas fa-bank '></i> Tindakan Sebut Harga
    </button>
<?php }  elseif($action_status == 'Pengarah' && $id_tindakan == 'Pengesah') { ?>
    <!-- Tindakan Button -->
    <button class="btn btn-sm btn-secondary" data-toggle="modal" data-target="#<?= $modalId ?>">
        <i class='fas fa-bank '></i> Tindakan Sebut Harga
    </button>
<?php } else { echo "<center><i class='fas fa-lock text-danger'></i></center>"; } ?>

    <!-- Modal -->
    <div class="modal fade" id="<?= $modalId ?>" tabindex="-1" role="dialog" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <form method="POST" action="proses/proses_tindakan_sebutharga_advance.php">
         
          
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

}
else {
	

    echo "<center><i class='fas fa-lock text-danger'></i></center>";
}
echo "</td>";


                        echo "</tr>"; 
						$no++;
                    }
                    ?>
                </tbody>
            </table>
			<!-- Modal for Pengesahan -->
<div class="modal fade" id="modalPengesahan" tabindex="-1" role="dialog" aria-labelledby="modalPengesahanLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form action="proses/proses_pengesahan_sebutharga.php" method="POST"><!-- proses/proses_pengesahan_sebutharga.php -->
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Pengesahan Permohonan Sebut Harga</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
		
		<?php $csrf_token = generateCSRFToken(); ?>
	<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
	
          <input type="hidden" name="id" id="pengesahan_id">
		  
<div class="form-group">
  <label>Rujukan Tender:</label>
  <input type="text" class="form-control" name="rujukan_tender" id="rujukan_tender" readonly>
</div>

<div class="form-group">
  <label>Rujukan eLIMS:</label>
  <input type="text" class="form-control" name="rujukan_elims" id="rujukan_elims" readonly>
</div>

          <div class="form-group">
            <label>Status Pengesahan:</label>
            <select name="approval_status" class="form-control" required>
              <option value=""> Pilih Status </option>
              <option value="Approved">Lulus</option>
              <option value="Rejected">Tolak</option>
            </select>
          </div>

          <div class="form-group">
            <label>Catatan (Jika Ada):</label>
            <textarea name="approval_remarks" class="form-control" rows="3"></textarea>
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

        </div>
    </div>
</div>

<!-- Modal Mohon Sebut Harga -->
<div class="modal fade" id="kemaskiniSebutHargaModal" tabindex="-1" role="dialog" aria-labelledby="kemaskiniSebutHargaModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <form action="proses/proses_kemaskini_sebutharga.php" method="POST" enctype="multipart/form-data">
	
	<?php $csrf_token = generateCSRFToken(); ?>
	<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

      <input type="hidden" name="id" id="kemaskini_id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Kemaskini Permohonan Sebut Harga</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          <!-- Boleh kekalkan blok pegawai (readonly) jika mahu -->

          <div class="form-group">
            <label>Jenis Permohonan:</label>
            <select name="request_type" class="form-control" required readonly>
              <option value="Tender">Tender</option>
            </select>
          </div>

          <div class="form-group">
            <label>Nombor Rujukan Tender</label>
            <input type="text" name="rujukan_tender" id="kemaskini_rujukan_tender" class="form-control"
                   style="text-transform: uppercase;" oninput="this.value=this.value.toUpperCase();">
          </div>

          <h5><b><span style="color:green">Maklumat Permohonan</span></b></h5>

          <!-- Tajuk Surat (test_title) + Rujuk Tuan + Tarikh Surat dd-mm-yyyy -->
          <div class="form-group">
            <label>Tajuk Surat</label>
            <input type="text" name="test_title" id="kemaskini_test_title" class="form-control"
                   style="text-transform: uppercase;" oninput="this.value=this.value.toUpperCase();" readonly>
          </div>

          <div class="form-group">
            <label>Rujuk Tuan</label>
            <input type="text" name="rujuk_tuan" id="kemaskini_rujuk_tuan" class="form-control" readonly>
          </div>

          <div class="form-group">
            <label>Tarikh Surat</label>
            <input type="text" name="tarikh_surat" id="kemaskini_tarikh_surat" class="form-control" placeholder="dd-mm-yyyy" readonly>
          </div>

         <!-- <div class="form-group">
            <label>Tajuk Permohonan</label> -->
            <input type="hidden" name="tajuk" id="kemaskini_tajuk" class="form-control"
           style="text-transform: uppercase;" oninput="this.value=this.value.toUpperCase();" readonly>
        <!--  </div> -->

          <div class="form-group">
            <label>Keterangan Permohonan</label>
            <textarea name="test_request" id="kemaskini_test_request" class="form-control" rows="3"></textarea>
          </div>

          <div class="form-group">
            <label>Keterangan Sampel</label>
            <textarea name="sampel" id="kemaskini_sampel" class="form-control" rows="3"></textarea>
          </div>

          <div class="form-group">
            <label>Lampiran (pilihan, biar kosong untuk kekalkan)</label>
            <input type="file" name="attachment" class="form-control-file">
          </div>

          <!-- Jika guna bahagian -->
          <input type="hidden" name="bahagian" id="kemaskini_bahagian">
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Simpan Kemaskini</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </form>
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
										
													<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/js/bootstrap-datepicker.min.js"></script>
<!-- Optional Malay locale -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/locales/bootstrap-datepicker.ms.min.js"></script>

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
$('#mohonSebutHargaRingkasModal').on('shown.bs.modal', function () {
  $('#tarikhSuratGroup').datepicker({
    format: 'dd-mm-yyyy',
    autoclose: true,
    todayHighlight: true,
    orientation: 'bottom',
    language: 'ms',          // remove if you don't want Malay labels
    container: '#mohonSebutHargaRingkasModal'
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
          <h5 class="modal-title">Pengesahan Bahagian</h5>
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
              $res = $conn->query("SELECT id, nama FROM lookup_bahagian_pengguna where status = '1' ORDER BY nama ASC");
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
		  
		  		  
		            <div class="form-group" >
  <label for="rujukan_jilid"><strong>Rujukan Jilid:</strong></label>

  <div style="display:flex; flex-direction:column; width:100%; ">
    <input type="text"
           class="form-control"
           name="rujukan_jilid"
           id="rujukan_jilid"
           value="" >
	  
		   
    <small class="text-muted">Masukkan Kod Kursus & Sub Kursus selepas Kod Bahagian (contoh: KP/STRIDE/KOD_BAHAGIAN <b>500-7/2</b>).</small>
  </div>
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





<div class="modal fade" id="modalPengesahanUnit" tabindex="-1" role="dialog" aria-labelledby="modalPengesahanBahagianLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form action="proses/proses_pengesahan_unit.php" method="POST">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Pengesahan Unit</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
		
		<?php $csrf_token = generateCSRFToken(); ?>
	<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
	
          <input type="hidden" name="id" id="id_pengesahan_bahagians">


		  
<div class="form-group">
            <label>Rujukan Tender</label>
            <input type="text" class="form-control" id="pengesahan_tenders" readonly>
</div>

		  
<div class="form-group">
            <label>Rujukan Jilid</label>
            <input type="text" class="form-control" id="pengesahan_jilids" readonly>
</div>


        
		  
		  <div class="form-group">
    <label>Tajuk Permohonan</label>
    <input type="text" class="form-control" id="tajuk_pengesahans" readonly>
</div>

<div class="form-group">
    <label>Keterangan Permohonan</label>
    <textarea class="form-control" id="ujian_pengesahans" rows="3" readonly></textarea>
</div>

<div class="form-group">
    <label>Keterangan Sampel</label>
    <textarea class="form-control" id="sampel_pengesahans" rows="3" readonly></textarea>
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
$('#modalPengesahanUnit').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    $('#id_pengesahan_bahagians').val(button.data('ids'));
    $('#pengesahan_tenders').val(button.data('tenders'));
 $('#pengesahan_jilids').val(button.data('jilids'));
    $('#tajuk_pengesahans').val(button.data('tajuks'));
    $('#ujian_pengesahans').val(button.data('ujians'));
    $('#sampel_pengesahans').val(button.data('sampels'));
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const buttons = document.querySelectorAll('.btnKemaskini');
  buttons.forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const set = (id,val)=>{ const el=document.getElementById(id); if(el) el.value = val||''; };

      set('kemaskini_id', btn.dataset.id);
      set('kemaskini_test_title', btn.dataset.test_title);
      set('kemaskini_rujuk_tuan', btn.dataset.rujuk_tuan);
      set('kemaskini_tarikh_surat', btn.dataset.tarikh_surat); // dd-mm-yyyy
      set('kemaskini_rujukan_tender', btn.dataset.rujukan_tender);
      set('kemaskini_test_request', btn.dataset.test_request);
      set('kemaskini_tajuk', btn.dataset.test_title); // jika "tajuk" = test_title atau boleh asingkan jika lain
      set('kemaskini_sampel', btn.dataset.sampel);
      set('kemaskini_bahagian', btn.dataset.bahagian);
    });
  });
});
</script>


<?php include 'include/footer.php'; ?> 

</body>
</html>
