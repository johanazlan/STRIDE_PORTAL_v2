<?php
require '../config/db.php';
$conn = getDbConnection();
$id = intval($_GET['id']);
$conn->query("UPDATE lookup_jenis_ujian SET status = '0' WHERE id = $id");
header("Location: ../pengurusan_utiliti.php?show=ujian");
