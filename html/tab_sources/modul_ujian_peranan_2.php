	<style>
    .form-group {
        display: flex;
        align-items: center;
        flex-wrap: nowrap; /* Prevent wrapping */
    }
    
    .form-group label {
        flex: 0 0 auto; /* Prevent label from stretching */
        width: 200px; /* Adjust width as needed */
        text-align: left; /* Align label text */
    }
    
    .form-group select {
        flex: 1; /* Allow select box to fill remaining space */
        max-width: 300px; /* Prevent it from growing too large */
    }
</style>
<div class="alert alert-info alert-outline alert-dismissible fade show" role="alert">
											Sila pindahkan rekod kepada unit terlibat.
											<button type="button" class="close" data-dismiss="alert" aria-label="Close">
												<span aria-hidden="true" class="la la-close"></span>
											</button>
										</div>
				
            <div class="card-body">
                <!-- Form Start -->
                <div class="d-flex">
                <form action="proses/proses_modul_ujian.php" method="POST" class="d-flex flex-column">
    <div class="form-group d-flex">
        <label for="bahagian" class="mr-5"><strong>Pilih Unit :</strong></label>
        <select class="form-control" name="bahagian_id" id="bahagian" style="width:350px" required>
            <option value=""></option>
            
            <?php while ($row = $result_bahagian->fetch_assoc()) { ?>
                <option value="<?= htmlspecialchars($row['id']); ?>">
                    <?= htmlspecialchars($row['nama']); ?>
                </option>
            <?php } ?>
        </select>
    </div>

    <!-- Hidden Input to Pass Stride ID -->
    <input type="hidden" name="stride_id" value="<?= htmlspecialchars($_GET['id']); ?>">
	<input type="hidden" name="tugasan" value="PILIH_BAHAGIAN">

    <!-- Left-Aligned Button -->
    <div class="text-left">
        <button type="submit" class="btn btn-primary mt-3">Hantar</button>
    </div>
</form>

                </div>
                <!-- Form End -->
            </div>