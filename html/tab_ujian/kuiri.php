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
<?php if ($id_tindakan == 'Pengguna' && $tindakansemasa == 'Pengguna'  ): ?>
    <form action="proses/hantar_kuiri.php" method="POST" class="mt-4">
        <input type="hidden" name="stride_id" value="<?= htmlspecialchars($data['stride_id']); ?>">
        <input type="hidden" name="daripada" value="Pemohon">
        <input type="hidden" name="kepada" value="Pengesah">
        
        <div class="form-group">
            <label for="catatan"><b>Catatan Balas Kuiri</b></label>
            <textarea name="catatan" class="form-control" rows="3" required></textarea>
        </div>
        <div class="text-left mt-3">
        <button type="submit" class="btn btn-success">Hantar Balasan</button>
		 </div>
    </form>
<?php endif; ?>
