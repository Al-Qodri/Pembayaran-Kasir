<?php
session_start();

// Cek keamanan: Harus Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM produk WHERE id = ?");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        // Opsional: Handle error jika produk sedang dipakai di tabel transaksi
        // echo "Gagal menghapus: " . $e->getMessage();
    }
}

// Redirect kembali ke halaman index
header("Location: index.php");
exit;
?>