<table class="table table-bordered">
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
        
        // 1. Cuci path dari database
        $clean_path = ltrim($file['file_path'], 'uploads/');
        $clean_path = ltrim($clean_path, '/');

        // 2. Set URL untuk kegunaan Browser/Link
        $file_url = BASE_URL . "/uploads/" . $clean_path;

        // 3. Set PATH SERVER untuk check extension (Guna UPLOADS_BASE)
        $file_path_server = UPLOADS_BASE . '/' . $clean_path;
        
        $file_name = htmlspecialchars($file['file_name']);
        
        // AMBIL EXTENSION: Gunakan $clean_path atau $file_path_server
        $file_ext = strtolower(pathinfo($clean_path, PATHINFO_EXTENSION));

        // 🎨 Icon Logic
        $icon = "<i class='fas fa-file'></i>"; 
        if ($file_ext == "pdf") $icon = "<i class='fas fa-file-pdf text-danger fa-2x'></i>";
        elseif (in_array($file_ext, ["doc", "docx"])) $icon = "<i class='fas fa-file-word text-primary fa-2x'></i>";
        elseif (in_array($file_ext, ["xls", "xlsx"])) $icon = "<i class='fas fa-file-excel text-success fa-2x'></i>";
        elseif (in_array($file_ext, ["ppt", "pptx"])) $icon = "<i class='fas fa-file-powerpoint text-warning fa-2x'></i>";
        elseif (in_array($file_ext, ["jpg", "jpeg", "png"])) $icon = "<i class='fas fa-file-image text-info fa-2x'></i>";

        // 🎯 Link Logic
        if ($file_ext == "pdf") {
            // Guna viewer.php untuk PDF
            $preview_link = "<a href='viewer.php?file=" . urlencode($file_url) . "' target='_blank'>$icon <small>$file_name</small></a>";
        } elseif (in_array($file_ext, ["doc", "docx", "xls", "xlsx", "ppt", "pptx"])) {
            // Guna Google Viewer (Perlu Full HTTPS URL)
            $google_viewer = "https://docs.google.com/gview?url=" . urlencode($file_url) . "&embedded=true";
            $preview_link = "<a href='$google_viewer' target='_blank'>$icon <small>$file_name</small></a>";
        } elseif (in_array($file_ext, ["jpg", "jpeg", "png"])) {
            // Link terus ke URL imej
            $preview_link = "<a href='$file_url' target='_blank'>$icon <small>$file_name</small></a>";
        } else {
            // Download untuk file lain
            $preview_link = "<a href='$file_url' download>$icon <small>$file_name</small></a>";
        }

        echo "<span class='m-2'>$preview_link</span>&nbsp;&nbsp;&nbsp;&nbsp;";
    }
}
 else {
    echo "<p>Tiada lampiran.</p>";
}
$stmt_files->close();
?>
</div>
        </th>
    </tr>
</table> 