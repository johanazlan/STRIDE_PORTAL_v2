<!-- START HEADER BOTTOM -->
			<div class="header-bottom">
				<div class="container">
					<!-- START MAIN MENU -->
					<nav class="main-menu">
						<ul class="nav metismenu">
							<li class="sidebar-header mobile-only"><span>NAVIGATION</span></li>
							<li>
								<a class="has-arrow" href="dashboard.php" aria-expanded="false"><i class="icon dripicons-meter"></i><span class="hide-menu">DASHBOARD</span></a>
							</li>
							<li>
								<a class="has-arrow" href="pdf_viewer.php?file=harga_perkhidmatan.pdf" target="_blank" aria-expanded="false"><i class="icon dripicons-document"></i><span class="hide-menu">HARGA PERKHIDMATAN</span></a>
							</li>
							
							<?php
							
							$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = 3");
							$stmt->bind_param("i", $user_id);
							$stmt->execute();
							$result = $stmt->get_result();
							$row = $result->fetch_assoc();
							$stmt->close();

							if ($row) { ?>
							<li>
								<a class="has-arrow" href="laporan.php" aria-expanded="false"><i class="icon dripicons-article"></i><span class="hide-menu">PIAGAM PELANGGAN</span></a>  
							</li>
							<?php } ?>
							
							<li>
    <a class="has-arrow" href="#" aria-expanded="false">
        <i class="icon dripicons-browser"></i>
        <span class="hide-menu">AKSES SISTEM</span>
    </a>

    <ul aria-expanded="false" class="collapse">

    <?php
    // Ambil data sistem dari database
    $sql = "SELECT nama, url FROM akses_sistem ORDER BY id ASC";
    $result = $conn->query($sql);

    while ($row = $result->fetch_assoc()) {
        $nama = htmlspecialchars($row['nama']);
        $url = htmlspecialchars($row['url']);
        echo "
        <li>
            <a href=\"$url\" target=\"_blank\">$nama</a>
        </li>";
    }
    ?>

    </ul>
</li>

							
							<?php
							
							$stmt = $conn->prepare("SELECT role_id FROM user_module_roles WHERE user_id = ? AND module_id = 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row) { ?>

<li>
<a class="has-arrow" href="#" aria-expanded="false"><i class="icon dripicons-gear"></i><span class="hide-menu">PENTADBIR</span></a>
<ul aria-expanded="false" class="collapse">
<li>
<a href="pengurusan_pengguna.php">Pengurusan Pengguna</a>
</li>
<li>
<a href="pengurusan_pengwakilan.php">Pengurusan Pengwakilan</a>
</li>
<li>
<a href="pengurusan_utiliti.php">Pengurusan Utiliti</a>
</li>
</ul>
</li>
<?php
} else {
    
}

?>
						</ul>
					</nav>
					<!-- END MAIN MENU -->
				</div>
			</div>
	<!-- END HEADER BOTTOM -->
