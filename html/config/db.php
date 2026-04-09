<?php

// database
require_once 'config.php';


function getDbConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    return $conn;
}

// Check if session variables are set; if not, provide default values or handle accordingly
$epikm_userid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$epikm_email = isset($_SESSION['email']) ? $_SESSION['email'] : null;
$epikm_username = isset($_SESSION['username']) ? $_SESSION['username'] : null;
$epikm_syarikat = isset($_SESSION['kod_syarikat']) ? $_SESSION['kod_syarikat'] : null;
$epikm_name = isset($_SESSION['name']) ? $_SESSION['name'] : null;
$epikm_nric = isset($_SESSION['nric']) ? $_SESSION['nric'] : null;
$epikm_category = isset($_SESSION['category']) ? $_SESSION['category'] : null;
$epikm_subcategory = isset($_SESSION['subcategory']) ? $_SESSION['subcategory'] : null;
$epikm_agency = isset($_SESSION['agency']) ? $_SESSION['agency'] : null;
$epikm_alamat = isset($_SESSION['alamat']) ? $_SESSION['alamat'] : null;
$epikm_poskod = isset($_SESSION['poskod']) ? $_SESSION['poskod'] : null;
$epikm_daerah = isset($_SESSION['daerah']) ? $_SESSION['daerah'] : null;
$epikm_negeri = isset($_SESSION['negeri']) ? $_SESSION['negeri'] : null;
$epikm_telefon = isset($_SESSION['telefon']) ? $_SESSION['telefon'] : null;
$epikm_faks = isset($_SESSION['faks']) ? $_SESSION['faks'] : null;


?>