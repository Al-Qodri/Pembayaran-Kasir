<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db custumer";

try {
    $conn = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    // Set mode error PDO ke Exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "Koneksi gagal: " . $e->getMessage();
}
?>