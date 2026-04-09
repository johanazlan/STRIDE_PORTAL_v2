<?php
session_start();
require 'include/protected.php';
require 'config/db.php';
require 'functions/functions.php';
$csrf_token = generateCSRFToken();

$conn = getDbConnection();

$user_id = $_SESSION['user_id'];

// Step 1: Get the user's role_id for module 4
$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = 3");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row) {
    $role_id = $row['role_id'];
}

// Prepare for POST submission
$report_titles = [
    'laporan1' => 'Piagam Ujian Bukan Tender',
    'laporan2' => 'Piagam Ujian Tender',
    'laporan3' => 'Piagam Penyiasatan',
   'laporan4' => 'Piagam Kajian Kes',
   'laporan5' => 'Piagam PDI',
   'laporan6' => 'Piagam FAT',


];

// Prepare for POST submission
$report_titles_sistem = [
    'report1' => 'Laporan Bahagian Mengikut Jenis Aktiviti Ujian',
	'report2' => 'Laporan Bahagian Mengikut Jenis Aktiviti Lain-Lain',
    'report3' => 'Laporan Perkhidmatan Teknikal',
	    'report4' => 'Laporan Perkhidmatan Teknikal Berbayar',
		'report5' => 'Laporan Perkhidmatan Teknikal Tidak Berbayar',
   'report6' => 'Laporan Pengujian Tender',
   'report7' => 'Laporan Pengujian Bukan Tender',
    // 'report8' => 'Laporan Pemantauan Prestasi', 
];

$jenis_ujian_options = [];
$stmtJenisUjian = $conn->prepare("SELECT id, nama FROM lookup_jenis_ujian ORDER BY nama ASC");
$stmtJenisUjian->execute();
$resultJenisUjian = $stmtJenisUjian->get_result();
while ($rowJenisUjian = $resultJenisUjian->fetch_assoc()) {
    $jenis_ujian_options[] = $rowJenisUjian;
}
$stmtJenisUjian->close();

$jenis_aktiviti_lain_options = [];
$stmtJenisAktivitiLain = $conn->prepare("SELECT id, nama FROM lookup_jenis_perkhidmatan_lain ORDER BY nama ASC");
$stmtJenisAktivitiLain->execute();
$resultJenisAktivitiLain = $stmtJenisAktivitiLain->get_result();
while ($rowJenisAktivitiLain = $resultJenisAktivitiLain->fetch_assoc()) {
    $jenis_aktiviti_lain_options[] = $rowJenisAktivitiLain;
}
$stmtJenisAktivitiLain->close();


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>PIAGAM PELANGGAN</title>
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

<?php if($role_id === 3 || $role_id === 23) { ?>
<div class="col-md-4">



<!--- TAB REKOD Bahagian Pengguna BERMULA --->
<div class="card">
  <div class="card-header" id="heading6">
    <h4 class="mb-0">
      PIAGAM PELANGGAN
    </h4>
</div>

<div class="card-body d-flex justify-content-center align-items-center" style="min-height:320px;">
    <form method="post" action="proses_laporan.php" class="needs-validation p-4 rounded bg-white" 
          style="min-width:340px; max-width:600px; width:100%;" novalidate
		  onsubmit="setTimeout(() => { location.reload(); }, 3000);" >
        <div class="row mb-3">
		 <div class="col-12 col-md-12">
            <label for="report_title" class="form-label fw-bold">Tajuk Piagam</label>
            <select name="report_title" id="report_title" class="form-control" style="width:95%"  required>
                <option value=""></option>
                <?php foreach ($report_titles as $key => $title): ?>
                    <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($title) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Sila pilih tajuk piagam.</div>
			</div>
        </div>
        <div class="row mb-4">
            <div class="col-12 col-md-12 mb-4">
                <label for="date_from" class="form-label fw-bold">Tarikh Mula</label>
            <!--    <input type="text" class="form-control datepicker" id="date_from" name="date_from" placeholder="dd-mm-yyyy" required autocomplete="off"> -->
<input type="text" class="form-control datepicker" id="date_from_piagam" name="date_from" placeholder="dd-mm-yyyy" required autocomplete="off">               
			   <div class="invalid-feedback">Sila pilih tarikh mula.</div>
            </div>
			
            <div class="col-12 col-md-12">
                <label for="date_to" class="form-label fw-bold">Tarikh Tamat</label>
               <!-- <input type="text" class="form-control datepicker" id="date_to" name="date_to" placeholder="dd-mm-yyyy" required autocomplete="off"> -->
                <input type="text" class="form-control datepicker" id="date_to_piagam" name="date_to" placeholder="dd-mm-yyyy" required autocomplete="off">
				<div class="invalid-feedback">Sila pilih tarikh tamat.</div>
            </div>
			
        </div>
        <div class="text-center">
	<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

           <button type="submit" class="btn btn-primary">Jana Piagam</button>
        </div>
    </form>
</div>




</div>
<!--- TAB REKOD Bahagian Pengguna BERAKHIR --->


<!--- accordion end here -->
</div>
<?php } ?>


<?php if($role_id === 23) { ?>
<div class="col-md-4">


<!--- TAB REKOD Bahagian Pengguna BERMULA --->
<div class="card">
  <div class="card-header" id="heading6">
    <h4 class="mb-0">
    PENCAPAIAN PIAGAM PELANGGAN
    </h4>
</div>

<div class="card-body d-flex justify-content-center align-items-center" style="min-height:320px;">
     <form action="proses_laporan_piagam.php" method="post" target="_blank" class="needs-validation p-4 rounded bg-white"
	 onsubmit="setTimeout(() => { location.reload(); }, 1000);" >
        
		<div class="row mb-4">
		<div class="col-6 col-md-6 mb-3">
            <label for="bulan" class="form-label">Pilihan Bulan</label>
            <select class="form-control" name="bulan" id="bulan" required>
                <option value="">-- Pilih Bulan --</option>
                <option value="01">Januari</option>
                <option value="02">Februari</option>
                <option value="03">Mac</option>
                <option value="04">April</option>
                <option value="05">Mei</option>
                <option value="06">Jun</option>
                <option value="07">Julai</option>
                <option value="08">Ogos</option>
                <option value="09">September</option>
                <option value="10">Oktober</option>
                <option value="11">November</option>
                <option value="12">Disember</option>
            </select>
        </div>
        <div class="col-6 col-md-6 mb-3">
            <label for="tahun" class="form-label">Tahun</label>
            <input type="number" class="form-control" name="tahun" id="tahun" value="<?= date('Y'); ?>" required>
        </div>
		</div>
		
	<div class="row mb-4">
  <div class="col-12 col-md-12 mb-4">
    <label for="spesifikasi_laksana" class="form-label fw-bold">
      Bil. Spesifikasi Perolehan Laksana
    </label>
    <input type="number" class="form-control" id="spesifikasi_laksana" name="spesifikasi_laksana" required autocomplete="off">
  </div>

  <div class="col-12 col-md-12">
    <label for="spesifikasi_laksana_capai" class="form-label fw-bold">
      Bil. Spesifikasi Perolehan Laksana Tidak Lebih 14 Hari
    </label>
    <input type="number" class="form-control" id="spesifikasi_laksana_capai" name="spesifikasi_laksana_capai" required autocomplete="off">
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const laksanaInput = document.getElementById('spesifikasi_laksana');
  const capaiInput = document.getElementById('spesifikasi_laksana_capai');

  // Update max dynamically whenever main value changes
  laksanaInput.addEventListener('input', function() {
    capaiInput.max = this.value;
  });

  // Prevent user from entering value larger than spesifikasi_laksana
  capaiInput.addEventListener('input', function() {
    const maxValue = parseInt(laksanaInput.value) || 0;
    if (parseInt(this.value) > maxValue) {
      alert("Nilai tidak boleh melebihi Bilangan Spesifikasi Perolehan Laksana.");
      this.value = maxValue;
    }
  });
});
</script>

		
		 <div class="text-center">
<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        <button type="submit" class="btn btn-primary">Jana Laporan</button>
		</div>
    </form>
</div>




</div>
<!--- TAB REKOD Bahagian Pengguna BERAKHIR --->


<!--- accordion end here -->
</div>
<?php } ?>

<?php if($role_id === 3 || $role_id === 23) { ?>
<div class="col-md-4">


<!--- TAB REKOD Bahagian Pengguna BERMULA --->
<div class="card">
  <div class="card-header" id="heading6">
    <h4 class="mb-0">
      PELAPORAN SISTEM
    </h4>
</div>

<div class="card-body d-flex justify-content-center align-items-center" style="min-height:320px;">
    <form method="post" action="proses_laporan_sistem_pdf.php" target="_blank" class="needs-validation p-4 rounded bg-white" 
          style="min-width:340px; max-width:600px; width:100%;" novalidate
		  onsubmit="setTimeout(() => { location.reload(); }, 1000);" >
        <div class="row mb-3">
		 <div class="col-12 col-md-12">
            <label for="report_title2" class="form-label fw-bold">Tajuk Pelaporan</label>
            <select name="report_title" id="report_title2" class="form-control" style="width:95%"  required>
                <option value=""></option>
                <?php foreach ($report_titles_sistem as $key2 => $title2): ?>
                    <option value="<?= htmlspecialchars($key2) ?>"><?= htmlspecialchars($title2) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Sila pilih tajuk piagam.</div>
			</div>
        </div>
		
		<div class="row mb-3">
		 <div class="col-12 col-md-12">
            <label for="report_title2" class="form-label fw-bold">Bahagian</label>
            <select name="bahagian_id" id="bahagian_id" class="form-control" style="width:95%"  required>
                <option value="0">Semua Bahagian</option>
               <option value="1">Pejabat Ketua Pengarah</option>
			   <option value="2">Pejabat Timbalan Ketua Pengarah Pembangunan dan Inovasi</option>
			   <option value="3">Pejabat Timbalan Ketua Pengarah Penyelidikan Pertahanan</option>
			   <option value="4">Bahagian Khidmat Pengurusan</option>
			   <option value="5">Bahagian Perancangan Strategik & Pengurusan Teknologi</option>
			   <option value="6">Bahagian Teknologi Elektronik & Komunikasi</option>
			   <option value="7">Bahagian Teknologi Prestasi Angkatan</option>
			   <option value="8">Bahagian Teknologi Pertahanan Kimia & Biologi</option>
			   <option value="9">Bahagian Teknologi Siber</option>
			   <option value="10">Bahagian Teknologi Robotik & Kecerdasan Buatan</option>
			   <option value="11">Bahagian Teknologi Senjata, Amunisi, Balistik, Eksplosif & Rekabentuk</option>
			   <option value="12">Bahagian Teknologi Maritim</option>
			   <option value="13">Bahagian Teknologi Aeroangkasa</option>
			   <option value="14">Bahagian Teknologi Automotif & Mekanikal</option>
			   <option value="15">Bahagian Teknologi Roket & Misil</option>
            </select> 
          
	  
			</div>
        </div>

		<div class="row mb-3" id="jenis_ujian_wrapper" style="display:none;">
		 <div class="col-12 col-md-12">
            <label for="jenis_ujian_id" class="form-label fw-bold">Jenis Ujian</label>
            <select name="jenis_ujian_id" id="jenis_ujian_id" class="form-control" style="width:95%">
                <option value="0">Semua Aktiviti</option>
                <?php foreach ($jenis_ujian_options as $jenisUjian): ?>
                    <option value="<?= (int)$jenisUjian['id'] ?>"><?= htmlspecialchars($jenisUjian['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Sila pilih jenis ujian.</div>
			</div>
        </div>

		<div class="row mb-3" id="jenis_aktiviti_lain_wrapper" style="display:none;">
		 <div class="col-12 col-md-12">
            <label for="jenis_aktiviti_lain_id" class="form-label fw-bold">Jenis Aktiviti Lain-Lain</label>
            <select name="jenis_aktiviti_lain_id" id="jenis_aktiviti_lain_id" class="form-control" style="width:95%">
                <option value="0">Semua Aktiviti</option>
                <?php foreach ($jenis_aktiviti_lain_options as $jenisAktivitiLain): ?>
                    <option value="<?= (int)$jenisAktivitiLain['id'] ?>"><?= htmlspecialchars($jenisAktivitiLain['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Sila pilih jenis aktiviti lain-lain.</div>
			</div>
        </div>
		
        <div class="row mb-4">
            <div class="col-12 col-md-12 mb-4">
                <label for="date_from" class="form-label fw-bold">Tarikh Mula</label>
              <!--  <input type="text" class="form-control datepicker" id="date_from" name="date_from" placeholder="dd-mm-yyyy" required autocomplete="off"> -->
<input type="text" class="form-control datepicker" id="date_from_sistem" name="date_from" placeholder="dd-mm-yyyy" required autocomplete="off">               
			   <div class="invalid-feedback">Sila pilih tarikh mula.</div>
            </div>
			
            <div class="col-12 col-md-12">
                <label for="date_to" class="form-label fw-bold">Tarikh Tamat</label>
              <!--  <input type="text" class="form-control datepicker" id="date_to" name="date_to" placeholder="dd-mm-yyyy" required autocomplete="off"> -->
                <input type="text" class="form-control datepicker" id="date_to_sistem" name="date_to" placeholder="dd-mm-yyyy" required autocomplete="off">
				<div class="invalid-feedback">Sila pilih tarikh tamat.</div>
            </div>
			
        </div>
        <div class="text-center">
	<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

           <button type="submit" class="btn btn-primary">Jana Laporan</button> 
        </div>
    </form>
</div>




</div>
<!--- TAB REKOD Bahagian Pengguna BERAKHIR --->


<!--- accordion end here -->
</div>
<?php } ?>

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
	
	
	<?php include 'include/footer.php'; ?>
	
	
<!-- Bootstrap Datepicker (You need to include the JS & CSS!) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/css/bootstrap-datepicker.min.css"/>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/js/bootstrap-datepicker.min.js"></script>
<script>
$(function(){
    $('.datepicker').datepicker({
        format: 'dd-mm-yyyy',
        autoclose: true,
        todayHighlight: true
    });

    // Enable Bootstrap validation style
    (function () {
        'use strict'
        var forms = document.querySelectorAll('.needs-validation')
        Array.prototype.slice.call(forms)
            .forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
    })()
});
</script>

<script>
function parseDMY(dmy) {
  // dmy: dd-mm-yyyy
  if (!dmy) return null;
  const parts = dmy.split('-');
  if (parts.length !== 3) return null;
  const dd = parseInt(parts[0], 10);
  const mm = parseInt(parts[1], 10) - 1; // JS month 0-11
  const yyyy = parseInt(parts[2], 10);
  const dt = new Date(yyyy, mm, dd);
  if (dt.getFullYear() !== yyyy || dt.getMonth() !== mm || dt.getDate() !== dd) return null;
  return dt;
}

function bindDateRange(fromSel, toSel) {
  const $from = $(fromSel);
  const $to   = $(toSel);

  // Init datepicker for these inputs (kalau belum init)
  $from.datepicker({ format:'dd-mm-yyyy', autoclose:true, todayHighlight:true });
  $to.datepicker({ format:'dd-mm-yyyy', autoclose:true, todayHighlight:true });

  function syncMinDate() {
    const fromVal = $from.val();
    const fromDate = parseDMY(fromVal);

    if (fromDate) {
      // set tarikh minimum untuk "to"
      $to.datepicker('setStartDate', fromDate);

      // kalau "to" lebih awal, auto betulkan ikut tarikh mula
      const toDate = parseDMY($to.val());
      if (toDate && toDate < fromDate) {
        $to.datepicker('setDate', fromVal);
      }
    } else {
      // kalau tarikh mula kosong, buang restriction
      $to.datepicker('setStartDate', null);
    }
  }

  // Bila pilih tarikh mula
  $from.on('changeDate change', syncMinDate);

  // Bila pilih tarikh tamat (double check)
  $to.on('changeDate change', function() {
    const fromDate = parseDMY($from.val());
    const toDate   = parseDMY($to.val());
    if (fromDate && toDate && toDate < fromDate) {
      alert('Tarikh tamat tidak boleh kurang daripada tarikh mula.');
      $to.datepicker('setDate', $from.val());
    }
  });

  // Run sekali kalau ada nilai awal
  syncMinDate();
}

$(function(){
  // ❗ Jangan init semua .datepicker 1 kali lagi secara global dengan ID duplicate.
  // Kita bind ikut pasangan.
  bindDateRange('#date_from_piagam', '#date_to_piagam');
  bindDateRange('#date_from_sistem', '#date_to_sistem');

  function syncJenisUjianField() {
    const reportTitle = $('#report_title2').val();
    const $ujianWrapper = $('#jenis_ujian_wrapper');
    const $ujianField = $('#jenis_ujian_id');
    const $lainWrapper = $('#jenis_aktiviti_lain_wrapper');
    const $lainField = $('#jenis_aktiviti_lain_id');
    const showUjian = reportTitle === 'report1';
    const showLain = reportTitle === 'report2';

    $ujianWrapper.toggle(showUjian);
    $ujianField.prop('required', showUjian);

    if (!showUjian) {
      $ujianField.val('0');
    }

    $lainWrapper.toggle(showLain);
    $lainField.prop('required', showLain);

    if (!showLain) {
      $lainField.val('0');
    }
  }

  $('#report_title2').on('change', syncJenisUjianField);
  syncJenisUjianField();

  // Bootstrap validation (kekal)
  (function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
          event.preventDefault()
          event.stopPropagation()
        }
        form.classList.add('was-validated')
      }, false)
    })
  })()
});
</script>


</body>
</html>
