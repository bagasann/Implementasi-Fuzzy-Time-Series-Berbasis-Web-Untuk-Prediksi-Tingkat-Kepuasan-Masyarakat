<?php
file_put_contents(__DIR__ . '/debug_dbphp.txt', 'db.php executed at '.date('Y-m-d H:i:s').PHP_EOL, FILE_APPEND);
$host = 'localhost';
$user = 'root';
$pass = 'password';
$db   = 'analisis_skm';

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die('Koneksi database gagal di db.php: ' . mysqli_connect_error());
} 