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
    .form-group textarea {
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
        <form action="proses/proses_modul_ujian.php" method="POST" >

            <!-- Keputusan Dropdown -->
            <div class="form-group">
                <label for="keputusan"><strong>Pengesahan :</strong></label>
                <select class="form-control" name="pengesahan" id="keputusan" required>
                    <option value=""> Sila Pilih </option>
                    <option value="Terima">Terima</option>
                    <option value="Kuiri">Kuiri</option>
                </select>
            </div>

            <!-- Pilih Unit (only visible if Terima) -->
            <div class="form-group" id="unit-wrapper">
                <label for="unit"><strong>Pilih Unit :</strong></label>
                <select class="form-control" name="unit_id" id="unit" style="width:350px">
                    <option value=""></option>
                    <?php while ($row = $result_unit->fetch_assoc()) { ?>
                        <option value="<?= htmlspecialchars($row['id']); ?>">
                            <?= htmlspecialchars($row['nama']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <!-- Catatan (remarks) -->
            <div class="form-group">
                <label for="catatan"><strong>Catatan :</strong></label>
                <textarea name="catatan" id="catatan" class="form-control" rows="3" placeholder="Masukkan catatan jika ada..."></textarea>
            </div>

            <!-- Hidden Inputs -->
            <input type="hidden" name="stride_id" value="<?= htmlspecialchars($stride_id); ?>">
            <input type="hidden" name="tugasan" value="PILIH_UNIT">

            <!-- Submit Button -->
            <div class="text-left">
                <button type="submit" class="btn btn-primary mt-3">Sahkan & Hantar</button>
            </div>
        </form>
    </div>
</div>
 
<!-- JavaScript to toggle unit field -->
<script>
    document.getElementById('keputusan').addEventListener('change', function () {
        const keputusan = this.value;
        const unitWrapper = document.getElementById('unit-wrapper');
        const unitSelect = document.getElementById('unit');

        if (keputusan === 'Terima') {
            unitWrapper.classList.remove('hidden');
            unitSelect.setAttribute('required', 'required');
        } else {
            unitWrapper.classList.add('hidden');
            unitSelect.removeAttribute('required');
            unitSelect.value = ''; // clear selection
        }
    });

    // Trigger once in case of pre-filled data
    document.addEventListener("DOMContentLoaded", () => {
        document.getElementById('keputusan').dispatchEvent(new Event('change'));
    });
</script>

<?php } else { 


	echo "<div class='col-md-12'>
    <div class='card'><center>Rekod Telah Diagihkan Kepada Unit</center></div></div>"; 

}
?>
