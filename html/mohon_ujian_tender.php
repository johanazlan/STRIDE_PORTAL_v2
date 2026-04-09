<?php
session_start();
require 'include/protected.php';
require 'include/roles.php';       // fungsi peranan khas

requireSpecialRole('OSC');         // block jika bukan OSC (redirect/403)
require 'config/db.php';
include 'functions/functions.php';

$conn = getDbConnection();

// Fetch Kategori Pelanggan
$query_pelanggan = "SELECT id, nama FROM lookup_kategori_pelanggan ORDER BY nama ASC";
$result_pelanggan = $conn->query($query_pelanggan);

$query_bahagian = "SELECT id, nama FROM lookup_bahagian_pengguna ORDER BY nama ASC";
$result_bahagian = $conn->query($query_bahagian);

// Fetch Jenis Ujian
// $query_ujian = "SELECT id, nama FROM lookup_jenis_ujian ORDER BY nama ASC";
// $result_ujian = $conn->query($query_ujian);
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
	<!-- START APP WRAPPER -->
	<div id="app">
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
									<h5 class="card-header"><b>Borang Permohonan Ujian Tender</b></h5>
									<div class="card-body">	
									
               <form id="ujianForm" enctype="multipart/form-data">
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

    <hr>

    <!-- Applicant Details -->
   <h5><b><font color=green>Maklumat Pelanggan</font></b></h5>
    <div class="row">
	
	<div class="col-md-6">
            <label for="name" class="form-label">Nama Pegawai Bertanggungjawab</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
		
		
       
        <div class="col-md-6">
            <label for="applicant_type" class="form-label">Kategori Pelanggan</label><font color='red' size='3px'><b>*</b></font>
          <select class="form-control" id="applicant_type" name="applicant_type" required>
    <option value=""></option>
    <?php while ($row = $result_pelanggan->fetch_assoc()) { ?>
        <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nama']); ?></option>
    <?php } ?>
</select>

        </div>
		
        
    </div>

    <div class="row mt-3">
      <div class="col-md-6">
            <label for="nric" class="form-label">Nama Syarikat / Jabatan / Agensi</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" id="company_name" name="company_name" required>
        </div>
		<div class="col-md-6">
            <label for="email" class="form-label">Jawatan Pegawai</label>
            <input type="text" class="form-control" id="jawatan" name="jawatan">
        </div>
		
      
    </div>
	
	 <div class="row mt-3">
	 
	 <div class="col-md-4">
            <label for="email" class="form-label">Email Rasmi</label><font color='red' size='3px'><b>*</b></font>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
		
		 
		 <div class="col-md-4">
            <label for="telephone" class="form-label">Telefon Bimbit</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" id="telephone" name="telephone" required >
        </div>
		 
				
		 <div class="col-md-4">
            <label for="telephone" class="form-label">Telefon Pejabat</label>
            <input type="text" class="form-control" id="telephone_office" maxlength="11"  name="telephone_office">
        </div>
		
	 </div>
	
	<div class="row mt-3">
	
        <div class="col-md-12">
            <label for="address" class="form-label">Alamat</label><font color='red' size='3px'><b>*</b></font>
            <textarea class="form-control" id="address" name="address" required></textarea>
        </div>
    </div>
	

<br>
    <!-- Ujian Tender Details -->
    <h5><b><font color=green>Maklumat Permohonan</font></b></h5>


  <!-- <div class="row mt-3">

		 <div class="col-md-6">
            <label for="reference_no" class="form-label">TAT / Piagam</label>
			<select class="form-control" id="tat" name="tat" required>
			<option value=""></option>
                <option value="45">45 Hari (Tender)</option>
                <option value="30">30 Hari (Bukan Tender)</option>
             
            </select>
        </div>
	    
		
		</div> -->
		
		
	   <div class="row mt-3">
      <!-- <div class="col-md-6">
            <label for="bahagian">Rujukan Bahagian</label><font color='red' size='3px'><b>*</b></font>
            <select name="bahagian" id="bahagian" class="form-control" required>
                <option value=""></option>
                <?php while ($row = $result_bahagian->fetch_assoc()) { ?>
                    <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nama']); ?></option>
                <?php } ?>
            </select>
        </div> -->

		
		<div class="col-md-12">
            <label for="rujukan_pelanggan" class="form-label">Rujukan Pelanggan</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" id="rujukan_pelanggan" name="rujukan_pelanggan" required>
        </div>


		
    </div>
	
	<div class="row mt-3">
	<div class="col-md-4">
    <label for="tarikh_permohonan" class="form-label">Tarikh Permohonan</label><font color='red' size='3px'><b>*</b></font>
    <input type="text" class="form-control datepicker" required style="width:100%;" id="tarikh_permohonan" name="tarikh_permohonan" autocomplete="off">
</div>

<!-- Tarikh Terima Surat (Default to Today) -->
<div class="col-md-4">
    <label for="tarikh_terima_surat" class="form-label">Tarikh Terima Surat</label><font color='red' size='3px'><b>*</b></font>
    <input type="text" class="form-control datepicker" style="width:100%;" id="tarikh_terima_surat" required name="tarikh_terima_surat" autocomplete="off">
</div>

<!-- Tarikh Terima Surat (Default to Today) -->
<div class="col-md-4">
    <label for="tarikh_jangka_terima_sampel" class="form-label">Tarikh Jangka Terima Sampel</label><font color='red' size='3px'><b>*</b></font>
    <input type="text" class="form-control datepicker" required style="width:100%;" id="tarikh_jangka_terima_sampel" name="tarikh_jangka_terima_sampel" autocomplete="off">
</div> 
		
	 </div>
	
	
		<div class="row mt-3">
		
		
		<div class="col-md-6">
    <label for="tat" class="form-label">Rujukan Tender (Rujukan Sebut Harga)</label><font color='red' size='3px'><b>*</b></font>
    <select class="form-control" id="tat" name="sebutharga" required onchange="fillTenderData(this)">
        <option value="">Sila Pilih</option>
        <?php
        $query = "SELECT a.id, a.portal_id, a.tender_reference, b.quotation_reference, a.test_title, 
				a.test_request, a.test_sample, a.kod_department, a.kod_unit 
                  FROM permohonan_sebutharga as a
                  JOIN senarai_sebut_harga as b ON a.portal_id = b.portal_id 
                  WHERE a.status = 'Received' AND a.type = 'Tender'";
        $result = $conn->query($query);

        while ($row = $result->fetch_assoc()) {
            $data_json = htmlspecialchars(json_encode([
                'tajuk' => $row['test_title'],
                'ujian' => $row['test_request'],
                'sampel' => $row['test_sample'],
				'tender_bahagian' => $row['kod_department'],
				'tender_unit' => $row['kod_unit']
            ]), ENT_QUOTES, 'UTF-8');
            echo "<option value='{$row['portal_id']}|{$row['tender_reference']}' data-details='{$data_json}'>
                    {$row['tender_reference']} ({$row['quotation_reference']}) 
                  </option>";
        }
        ?>
    </select>
</div>

		
		
		  <div class="col-md-6">
            <label for="rujukan_tender" class="form-label">Kod Penender</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" id="rujukan_tender" required name="rujukan_tender">
        </div> 
		
		
		
	</div>
	
	<div class="row mt-3">
    <div class="col-md-12">
        <label class="form-label">Tajuk Permohonan</label><font color='red' size='3px'><b>*</b></font>
        <input type="text" class="form-control" id="tajuk" name="tajuk" readonly>
		<input type="hidden" class="form-control" id="tender_bahagian" name="tender_bahagian" readonly>
		<input type="hidden" class="form-control" id="tender_unit" name="tender_unit" readonly>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-12">
        <label class="form-label">Keterangan Permohonan</label><font color='red' size='3px'><b>*</b></font>
        <textarea class="form-control" id="ujian" name="ujian" rows="2" readonly></textarea>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-6">
        <label class="form-label">Keterangan Sampel</label><font color='red' size='3px'><b>*</b></font>
        <textarea class="form-control" id="sampel" name="sampel" rows="2" readonly></textarea>
    </div>

    <div class="col-md-6">
        <label class="form-label">Lokasi Penyimpanan Sampel</label><font color='red' size='3px'><b>*</b></font>
        <textarea class="form-control" id="lokasi" name="lokasi" required rows="2"></textarea>
    </div>
</div>

	 <div class="row mt-3">
	  <div class="col-md-6">
            <label for="address" class="form-label">Bilangan Contoh</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" id="bilangan_contoh" name="bilangan_contoh"  required>
        </div>
		
		<div class="col-md-6">
            <label for="address" class="form-label">Pengenalan Contoh Ujian</label><font color='red' size='3px'><b>*</b></font>
           <input type="text" class="form-control" id="pengenalan_contoh_ujian" name="pengenalan_contoh_ujian" required>
        </div>
		 </div>
	
 <div class="row mt-3">
        <div class="col-md-12">
            <label class="form-label">Lampiran Dokumen (Jika Ada)</label>
            <div id="dropzone" class="dropzone"></div>
        </div>
    </div>
	
	
	 <hr>
	
<br>
	<h5><b><font color=green>Maklumat Penghantar</font></b>(<a href="#" onclick="salinMaklumat(); return false;">Salin dari maklumat pelanggan)</a></h5>
  <div class="row mt-3">
  
<div class="col-md-4">
            <label for="penghantar_nama" class="form-label">Nama Penuh</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" id="penghantar_nama" name="penghantar_nama" required>
        </div>
		
	<div class="col-md-2">
            <label for="penghantar_nric" class="form-label">NRIC / ID Tentera</label>
            <input type="text" class="form-control" id="penghantar_nric" name="penghantar_nric" maxlength="12" >
        </div>
		
	<div class="col-md-4">
            <label for="penghantar_emel" class="form-label">Emel Rasmi</label><font color='red' size='3px'><b>*</b></font>
            <input type="email" class="form-control" id="penghantar_emel" name="penghantar_emel"  required>
        </div>
		
		 	<div class="col-md-2">
            <label for="penghantar_telefon" class="form-label">Nombor Telefon Bimbit</label><font color='red' size='3px'><b>*</b></font>
            <input type="text" class="form-control" id="penghantar_telefon" name="penghantar_telefon"  required>
        </div>
	    
		</div> 
		
		
    <!-- Multi-File Upload Section -->
  

    <div class="mt-4">
	<input type="hidden" id="permohonan_id" name="permohonan_id">
	<input type="hidden" id="kategori" name="kategori" value="ujian_tender">
        <button type="submit" class="btn btn-success">Hantar Permohonan</button>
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
	
 

<script>
Dropzone.autoDiscover = false;

var myDropzone = new Dropzone("#dropzone", {
    url: "upload_attachments.php", // Ensure it sends files to the correct script
    paramName: "file",
    maxFilesize: 5, // 5MB per file
    acceptedFiles: ".pdf,.doc,.docx,.jpg,.png, application/vnd.ms-excel, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, .xls, .xlsx",
    addRemoveLinks: true,
    uploadMultiple: false, // Ensure it's one file at a time
    parallelUploads: 1,
    autoProcessQueue: false, // 🛑 Stop automatic uploads
    init: function() {
        let dz = this;

        document.getElementById("ujianForm").addEventListener("submit", function(event) {
            event.preventDefault();

            var formData = new FormData(this);
            var submitButton = document.querySelector("button[type='submit']");
            submitButton.disabled = true; // Prevent multiple submissions

            fetch("proses_permohonan_ujian_tender.php", {
                method: "POST",
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                submitButton.disabled = false;

                if (data.status === "exists") {
                    Swal.fire({
                        icon: 'error',
                        title: 'Rekod Wujud!',
                        text: data.message
                    });
                } else if (data.status === "success") {
    // Store permohonan_id to send with Dropzone file uploads
    $("#permohonan_id").val(data.permohonan_id);

    Swal.fire({
        icon: 'success',
        title: 'Berjaya!',
        text: data.message
    }).then(() => {
        if (dz.getQueuedFiles().length > 0) {
            // Start uploading files **only if there are files**
            dz.options.autoProcessQueue = true;
            dz.processQueue();

            // Redirect **after** all files are uploaded
            dz.on("queuecomplete", function () {
                window.location.href = "pengurusan_ujian_tender.php";
            });
        } else {
            // Redirect immediately if no files
            window.location.href = "pengurusan_ujian_tender.php";
        }
    });
}

            })
            .catch(error => {
                submitButton.disabled = false;
                console.error(error);
                Swal.fire({
                    icon: 'error',
                    title: 'Ralat!',
                    text: 'Terdapat masalah menghantar permohonan. Sila hubungi pentadbir sistem.'
                });
            });
        });

        this.on("sending", function(file, xhr, formData) {
            formData.append("permohonan_id", $("#permohonan_id").val()); // Ensure correct ID is passed
			formData.append("kategori", $("#kategori").val()); // Ensure correct ID is passed
        });

        this.on("queuecomplete", function() {
            window.location.href = "pengurusan_ujian_tender.php"; // Redirect after all files are uploaded
        });
    },
    success: function(file, response) {
        console.log("File uploaded successfully: ", response);
    },
    error: function(file, response) {
        console.log("Error uploading file: ", response); 
    }
});


</script>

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
    $("#address").val("");
	$("#company_name").val("");
	$("#jawatan").val("");
	$("#telephone_office").val("");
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


 // Populate Unit List Based on Bahagian
    $("#bahagian").on("change", function () {
        var bahagian_id = $(this).val();
        if (bahagian_id) {
            $.ajax({
                url: "ajax/get_units.php",
                type: "POST",
                data: { bahagian_id: bahagian_id },
                success: function (response) {
                    $("#unit").html(response);
                }
            });
        } else {
            $("#unit").html('<option value="">-- Pilih Unit --</option>');
        }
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
function fillTenderData(selectElement) {
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    const data = selectedOption.getAttribute('data-details');
    
    if (data) {
        const parsed = JSON.parse(data);
        document.getElementById('tajuk').value = parsed.tajuk || '';
        document.getElementById('ujian').value = parsed.ujian || '';
        document.getElementById('sampel').value = parsed.sampel || '';
		document.getElementById('tender_bahagian').value = parsed.tender_bahagian || '';
		document.getElementById('tender_unit').value = parsed.tender_unit || '';
    } else {
        document.getElementById('tajuk').value = '';
        document.getElementById('ujian').value = '';
        document.getElementById('sampel').value = '';
		document.getElementById('tender_bahagian').value = '';
		document.getElementById('tender_unit').value = '';
    }
}
</script>
<script>
function salinMaklumat() {
    document.getElementById('penghantar_nama').value = document.getElementById('name').value;
    document.getElementById('penghantar_emel').value = document.getElementById('email').value;
    document.getElementById('penghantar_telefon').value = document.getElementById('telephone').value;
}
</script>

													</body>
													</html>
