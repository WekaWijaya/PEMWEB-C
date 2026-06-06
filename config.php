<?php

$host = "localhost";
$user = "hafidz";
$pass = "password_mysql_anda";
$db   = "db_mahasiswa";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>