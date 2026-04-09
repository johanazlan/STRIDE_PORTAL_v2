<?php
require 'config/db.php';

$conn = getDbConnection();
$searchQuery = $_POST['searchQuery'];

// ✅ Improved query with JOIN to fetch `kategori_pelanggan` from `lookup_kategori_pelanggan`
$query = "SELECT 
            a.*, 
            lkp.id AS kategori_pelanggan_id, 
            lkp.nama AS kategori_pelanggan 
          FROM applicants a 
          LEFT JOIN lookup_kategori_pelanggan lkp 
          ON a.category_id = lkp.id 
          WHERE a.email = ?"; 

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $searchQuery);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $applicant = $result->fetch_assoc();
    $kategori_id = htmlspecialchars($applicant['kategori_pelanggan_id']);
    $kategori_nama = htmlspecialchars($applicant['kategori_pelanggan']);

	 $address = str_replace(["\r\n", "\r", "\n"], "\\n", htmlspecialchars($applicant['address'], ENT_QUOTES));

    echo "<p class='text-success'>Rekod Pelanggan Ditemui: " . htmlspecialchars($applicant['name']) . " (" . htmlspecialchars($applicant['email']) . ")</p>";
//// $('#address').val('".htmlspecialchars($applicant['address'])."');
echo "<script>
    $('#applicant_type').val('$kategori_id'); 
    $('#name').val('".htmlspecialchars($applicant['name'], ENT_QUOTES)."');
    $('#nric').val('".htmlspecialchars($applicant['nric'], ENT_QUOTES)."');
    $('#jawatan').val('".htmlspecialchars($applicant['designation'], ENT_QUOTES)."');
    $('#company_name').val('".htmlspecialchars($applicant['company_name'], ENT_QUOTES)."');
    $('#email').val('".htmlspecialchars($applicant['email'], ENT_QUOTES)."');
    $('#telephone').val('".htmlspecialchars($applicant['telephone'], ENT_QUOTES)."');
	 $('#telephone_office').val('".htmlspecialchars($applicant['telephone_office'], ENT_QUOTES)."');
	$('#address').val('$address');
</script>";

} else {
    echo "<p class='text-danger'>Tiada rekod ditemui, sila isi maklumat pelanggan.</p>";
}

$stmt->close();
?>
