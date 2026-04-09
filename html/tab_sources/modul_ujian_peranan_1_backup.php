 <p>
										<table class="table table-bordered" >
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
                                            <td><?= htmlspecialchars($data['rujukan_pelanggan']); ?></td>
											 <th>Rujukan Tender (jika ada)</th>
                                            <td><?= htmlspecialchars($data['rujukan_tender']); ?></td>
                                        </tr>
										 </table>	
										 <br>
										 <table class="table table-bordered" >
										  <tr>
                                            <th colspan=1>Rujukan Bahagian</th>
                                            <td  colspan=3><?= htmlspecialchars($data['bahagian_pengguna']); ?></td>
                                        </tr>
                                        <tr>
                                            <th colspan=1>Butiran Ujian & Sampel</th>
                                            <td  colspan=3><?= nl2br(htmlspecialchars($data['ujian'])); ?></td>
                                        </tr>
										 
										<tr>
                                            <th colspan=1>Lokasi Penyimpanan Sampel</th>
                                            <td  colspan=3><?= nl2br(htmlspecialchars($data['lokasi_penyimpanan'])); ?></td>
                                        </tr>
										
										<tr>
                                            <th colspan=4>
											<h5><b>Lampiran Dokumen</b></h5>
											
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
										 <br>
										 <table class="table table-bordered" >
                                        <tr>
                                            <th  colspan=1>Nama Penghantar</th>
                                            <td   colspan=3><?= htmlspecialchars($data['penghantar_nama']); ?></td>
											
                                        </tr>
                                      
                                        <tr>
										<th>Nombor Telefon Penghantar</th>
                                            <td><?= htmlspecialchars($data['penghantar_telefon']); ?></td>
                                            <th>Emel Rasmi Penghantar</th>
                                            <td><?= htmlspecialchars($data['penghantar_emel']); ?></td>
											
                                        </tr>
										
                                        
                                    </table>	
									  <a href="tugasan.php" class="btn btn-secondary">⬅ Kembali</a>
									</p>