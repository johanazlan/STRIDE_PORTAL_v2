<style>
    .form-group {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        margin-bottom: 1rem;
    }

    .form-group label {
        flex: 0 0 auto;
        width: 200px;
        text-align: left;
    }

    .form-group select,
    .form-group textarea,
    .form-group input {
        flex: 1;
        max-width: 350px;
    }

    .hidden {
        display: none !important;
    }
</style>

<?php if($status_sah == '0') { ?>
<div class="alert alert-info alert-outline alert-dismissible fade show" role="alert">
    Sila sahkan maklumat permohonan ujian & tentukan unit yang akan memproses permohonan ini.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true" class="la la-close"></span>
    </button>
</div>

<div class="card-body">
    <div class="d-flex">
        <form action="proses/proses_modul_ujian.php" method="POST">

            <!-- Pengesahan -->
            <div class="form-group">
                <label for="keputusan"><strong>Pengesahan :</strong></label>
                <select class="form-control" name="pengesahan" id="keputusan" required>
                    <option value=""> Sila Pilih </option>
                    <option value="Terima">Terima</option>
                    <option value="Kuiri">Kuiri</option>
                </select>
            </div>

            <!-- Pilih Unit -->
            <div class="form-group hidden" id="unit-wrapper">
                <label for="unit"><strong>Pilih Unit :</strong></label>
                <select class="form-control" name="unit_id" id="unit">
                    <option value=""></option>
                    <?php while ($row = $result_unit->fetch_assoc()) { ?>
                        <option value="<?= htmlspecialchars($row['id']); ?>">
                            <?= htmlspecialchars($row['nama']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <!-- Rujukan Jilid -->
           <div class="form-group hidden" id="rujukan-jilid-wrapper">
  <label for="rujukan_jilid"><strong>Rujukan Jilid Bagi KP/STRIDE/<?php echo htmlspecialchars($data['kod_jilid']); ?>:</strong></label>

  <div style="display:flex; flex-direction:column; width:100%; max-width:350px;">
    <input type="text"
           class="form-control"
           name="rujukan_jilid"
           id="rujukan_jilid"
           value="" >
	 <input type="hidden" name="depan_jilid" value="KP/STRIDE/<?php echo htmlspecialchars($data['kod_jilid']); ?>" >	   
		   
    <small class="text-muted">Masukkan Kod Kursus & Sub Kursus selepas Kod Bahagian (contoh: KP/STRIDE/ABC 500-7/2).</small>
  </div>
</div>

            <!-- Catatan -->
            <div class="form-group">
                <label for="catatan"><strong>Catatan :</strong></label>
                <textarea name="catatan" id="catatan" class="form-control" rows="3" placeholder="Masukkan catatan jika ada..."></textarea>
            </div>

            <!-- Hidden Inputs --> 
            <input type="hidden" name="stride_id" value="<?= htmlspecialchars($stride_id); ?>">
             <input type="hidden" name="kod_bhgn" value="<?= htmlspecialchars($data['ownership']); ?>">

			<input type="hidden" name="tugasan" value="PILIH_UNIT">
 
            <!-- Submit -->
            <div class="text-left">
                <button type="submit" class="btn btn-primary mt-3">Sahkan & Hantar</button>
            </div>
        </form>
    </div>
</div>

<!-- Toggle Logic -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const keputusan      = document.getElementById('keputusan');
    const unitWrapper    = document.getElementById('unit-wrapper');
    const rujukanWrapper = document.getElementById('rujukan-jilid-wrapper');
    const unitSelect     = document.getElementById('unit');
    const rujukanInput   = document.getElementById('rujukan_jilid');

    function toggleFields() {
        if (keputusan.value === 'Terima') {
            unitWrapper.classList.remove('hidden');
            rujukanWrapper.classList.remove('hidden');
            unitSelect.setAttribute('required', 'required');
            rujukanInput.setAttribute('required', 'required');
            rujukanInput.value = "";
			//KP/STRIDE/<?php echo addslashes($data['kod_jilid']); ?>   <- asal dari dalam ""
        } else {
            unitWrapper.classList.add('hidden');
            rujukanWrapper.classList.add('hidden');
            unitSelect.removeAttribute('required');
            rujukanInput.removeAttribute('required');
            unitSelect.value = '';
            // Keep fixed value intact even when hidden
            rujukanInput.value = "KP/STRIDE/<?php echo addslashes($data['kod_jilid']); ?>";
        }
    }

    keputusan.addEventListener('change', toggleFields);
    toggleFields(); // run once on page load
});
</script>

<?php } else { ?>

<div class='col-md-12'>
    <div class='card'>
        <center>Rekod Telah Diagihkan Kepada Unit</center>
    </div>
</div>

<?php } ?>
