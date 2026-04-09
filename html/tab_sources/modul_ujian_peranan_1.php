<form action="proses/update_modul_ujian_peranan_1.php" method="POST">
<input type="hidden" name="id" value="<?= htmlspecialchars($data['id']); ?>">

<table class="table table-bordered">
    <tr>
        <th>Stride ID</th>
        <td><?= htmlspecialchars($data['stride_id']); ?></td>
        <th>Jenis Permohonan</th>
        <td><?= htmlspecialchars($data['jenis_permohonan']); ?></td>
    </tr>
    <tr>
        <th>Tarikh & Masa Mohon</th>
        <td><?= date("d-m-Y H:i:s", strtotime($data['date_created'])); ?></td>
        <th>Tarikh Terima Surat</th>
        <td><?= date("d-m-Y H:i:s", strtotime($data['date_created'])); ?></td>
    </tr>
    <tr>
        <th>Rujukan Pelanggan</th>
        <td>
            <?php if ($id_tindakan == 'Pengguna'): ?>
                <input type="text" name="rujukan_pelanggan" class="form-control" value="<?= htmlspecialchars($data['rujukan_pelanggan']); ?>">
            <?php else: ?>
                <?= htmlspecialchars($data['rujukan_pelanggan']); ?>
            <?php endif; ?>
        </td>
        <th><?php if($jenis_permohonan == 'Ujian Tender') { ?>Rujukan Tender (jika ada)<?php } ?></th>
        <td>
		<?php if($jenis_permohonan == 'Ujian Tender') { ?>
            <?php if ($id_tindakan == 'Pengguna'): ?>
                <input type="text" name="rujukan_tender" class="form-control" value="<?= htmlspecialchars($data['rujukan_tender']); ?>">
            <?php else: ?>
                <?= htmlspecialchars($data['rujukan_tender']); ?>
            <?php endif; ?>
			
		<?php } ?>
        </td>
    </tr>
</table>

<table class="table table-bordered">
    <tr>
    <th>Rujukan Bahagian</th>
    <td colspan="3">
        <?php if ($id_tindakan == 'Pengguna'): ?>
            <select name="ownership" class="form-control" required>
                <option value=""> Pilih Bahagian </option>
                <?php
                $bahagian_query = "SELECT id, nama FROM lookup_bahagian_pengguna WHERE status = '1' ORDER BY nama ASC";
                $result_bahagian = $conn->query($bahagian_query);
                while ($row = $result_bahagian->fetch_assoc()):
                    $selected = ($row['id'] == $data['ownership']) ? 'selected' : '';
                ?>
                    <option value="<?= $row['id']; ?>" <?= $selected; ?>>
                        <?= htmlspecialchars($row['nama']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        <?php else: ?>
            <?= htmlspecialchars($data['bahagian_pengguna']); ?>
        <?php endif; ?>
    </td>
</tr>

<tr>
    <th>Rujukan Unit</th>
    <td colspan="3">
      
            <?= htmlspecialchars($data['unit_pengguna'] ?? ''); ?> 
        
    </td>
</tr>

    <tr>
        <th colspan=1>Butiran Ujian & Sampel</th>
        <td colspan=3>
            <?php if ($id_tindakan == 'Pengguna'): ?>
                <textarea name="ujian" class="form-control"><?= htmlspecialchars($data['ujian']); ?></textarea>
            <?php else: ?>
                <?= nl2br(htmlspecialchars($data['ujian'])); ?>
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <th colspan=1>Lokasi Penyimpanan Sampel</th>
        <td colspan=3>
            <?php if ($id_tindakan == 'Pengguna'): ?>
                <textarea name="lokasi_penyimpanan" class="form-control"><?= htmlspecialchars($data['lokasi_penyimpanan']); ?></textarea>
            <?php else: ?>
                <?= nl2br(htmlspecialchars($data['lokasi_penyimpanan'])); ?>
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <th colspan=4><h5><b>Lampiran Dokumen</b></h5>
            <!-- Your existing document preview logic remains unchanged -->
               <div class="document-preview mt-3">
<?php
// Fetch uploaded documents
$query_files = "SELECT file_path, file_name FROM attachments WHERE permohonan_id = ?";
$stmt_files = $conn->prepare($query_files);
$stmt_files->bind_param("s", $data['id']);
$stmt_files->execute();
$result_files = $stmt_files->get_result();

if ($result_files->num_rows > 0) {
    while ($file = $result_files->fetch_assoc()) {
        $file_path = "/var/www/s1.zone82.com/uploads/" . $file['file_path'];
        $file_name = htmlspecialchars($file['file_name']);
        $file_ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));

        // 🎨 Use Font Awesome Icons
        $icon = "<i class='fas fa-file'></i>"; // Default File Icon
        if ($file_ext == "pdf") $icon = "<i class='fas fa-file-pdf text-danger fa-2x'></i>";
        elseif (in_array($file_ext, ["doc", "docx"])) $icon = "<i class='fas fa-file-word text-primary fa-2x'></i>";
        elseif (in_array($file_ext, ["xls", "xlsx"])) $icon = "<i class='fas fa-file-excel text-success fa-2x'></i>";
        elseif (in_array($file_ext, ["ppt", "pptx"])) $icon = "<i class='fas fa-file-powerpoint text-warning fa-2x'></i>";
        elseif (in_array($file_ext, ["jpg", "jpeg", "png"])) $icon = "<i class='fas fa-file-image text-info fa-2x'></i>";

        // 🎯 Create file preview/download link
        if ($file_ext == "pdf") {
            // Open PDF in viewer.php
            $preview_link = "<a href='viewer.php?file=$file_path' target='_blank'>$icon <small>$file_name</small></a>";
        } elseif (in_array($file_ext, ["doc", "docx", "xls", "xlsx", "ppt", "pptx"])) {
            // Fix Google Docs Viewer URL (Must be FULL URL with HTTPS)
            $full_url = "https://s1.zone82.com/uploads/" . urlencode($file['file_path']);
            $google_viewer = "https://docs.google.com/gview?url=$full_url&embedded=true";
            $preview_link = "<a href='$google_viewer' target='_blank'>$icon <small>$file_name</small></a>";
        } elseif (in_array($file_ext, ["jpg", "jpeg", "png"])) {
            // Open image in a new tab
            $preview_link = "<a href='$file_path' target='_blank'>$icon <small>$file_name</small></a>";
        } else {
            // If no preview is available, offer download
            $preview_link = "<a href='$file_path' download>$icon <small>$file_name</small></a>";
        }

        echo "<span class='m-2'>$preview_link</span>&nbsp;&nbsp;&nbsp;&nbsp;";
    }
} else {
    echo "<p>Tiada lampiran.</p>";
}
$stmt_files->close();
?>
</div>
        </th>
    </tr>
</table>

<table class="table table-bordered">
    <tr>
        <th>Nama Penghantar</th>
        <td colspan=3>
            <?php if ($id_tindakan == 'Pengguna'): ?>
                <input type="text" name="penghantar_nama" class="form-control" value="<?= htmlspecialchars($data['penghantar_nama']); ?>">
            <?php else: ?>
                <?= htmlspecialchars($data['penghantar_nama']); ?>
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <th>Nombor Telefon Penghantar</th>
        <td>
            <?php if ($id_tindakan == 'Pengguna'): ?>
                <input type="text" name="penghantar_telefon" class="form-control" value="<?= htmlspecialchars($data['penghantar_telefon']); ?>">
            <?php else: ?>
                <?= htmlspecialchars($data['penghantar_telefon']); ?>
            <?php endif; ?>
        </td>
        <th>Emel Rasmi Penghantar</th>
        <td>
            <?php if ($id_tindakan == 'Pengguna'): ?>
                <input type="email" name="penghantar_emel" class="form-control" value="<?= htmlspecialchars($data['penghantar_emel']); ?>">
            <?php else: ?>
                <?= htmlspecialchars($data['penghantar_emel']); ?>
            <?php endif; ?>
        </td>
    </tr>
</table>

<!-- Submit Button -->
<?php if ($id_tindakan == 'Pengguna'): ?>
    <div class="text-left mt-3">
        <button type="submit" class="btn btn-primary">💾 Kemaskini Permohonan</button>
    </div>
<?php endif; ?>
<a href="tugasan.php" class="btn btn-secondary mt-3">⬅ Kembali</a>
</form>

<hr>
<h5 class="mt-5"><b>Rekod Kuiri</b></h5>

<table class="table table-bordered">
    <thead class="thead-dark">
        <tr>
            <th  style="width:5%">#</th>
            <th  style="width:15%">Daripada</th>
            <th  style="width:15%">Kepada</th>
            <th  style="width:45%">Catatan</th>
            <th  style="width:20%">Tarikh & Masa</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $rekod_stmt = $conn->prepare("SELECT * FROM rekod_kuiri, users WHERE rekod_kuiri.user_id = users.id AND rekod_kuiri.stride_id = ? ORDER BY rekod_kuiri.tarikh_masa DESC");
        $rekod_stmt->bind_param("s", $data['stride_id']);
        $rekod_stmt->execute();
        $rekod_result = $rekod_stmt->get_result();

        if ($rekod_result->num_rows > 0):
            $bil = 1;
            while ($row = $rekod_result->fetch_assoc()):
        ?>
            <tr>
                <td><?= $bil++; ?></td>
                <td><?= htmlspecialchars($row['daripada']); ?><br>
				(<?= htmlspecialchars(ucfirst(strtolower($row['name']))); ?>)
				</td>
                <td><?= htmlspecialchars($row['kepada']); ?></td>
                <td><?= nl2br(htmlspecialchars($row['catatan'])); ?></td>
                <td><?= date("d-m-Y H:i:s", strtotime($row['tarikh_masa'])); ?></td>
            </tr>
        <?php
            endwhile;
        else:
        ?>
            <tr>
                <td colspan="5">Tiada rekod kuiri.</td>
            </tr>
        <?php endif; $rekod_stmt->close(); ?>
    </tbody>
</table>

<!-- 📨 Borang Balas Kuiri -->
<?php if ($id_tindakan == 'Pengguna'): ?>
    <form action="proses/hantar_kuiri.php" method="POST" class="mt-4">
        <input type="hidden" name="stride_id" value="<?= htmlspecialchars($data['stride_id']); ?>">
        <input type="hidden" name="daripada" value="Pemohon">
        <input type="hidden" name="kepada" value="Pengesah">
        
        <div class="form-group">
            <label for="catatan"><b>Catatan Balas Kuiri</b></label>
            <textarea name="catatan" class="form-control" rows="3" required></textarea>
        </div>
        <button type="submit" class="btn btn-success">Hantar Balasan</button>
    </form>
<?php endif; ?>
