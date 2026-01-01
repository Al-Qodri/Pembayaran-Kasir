<?php
session_start();

// Proteksi Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

if (isset($_GET['id'])) {
    $id_trx = $_GET['id'];

    try {
        // Mulai Transaksi Database agar Aman
        $conn->beginTransaction();

        // 1. Ambil detail produk yang dibeli pada transaksi ini
        $stmt = $conn->prepare("SELECT id_produk, jumlah FROM transaksi_detail WHERE id_transaksi = ?");
        $stmt->execute([$id_trx]);
        $items = $stmt->fetchAll();

        // 2. Kembalikan stok untuk setiap barang
        foreach ($items as $item) {
            // UPDATE: Ganti 'stok' menjadi 'STOK' agar sesuai tabel baru
            $update_stok = $conn->prepare("UPDATE produk SET STOK = STOK + ? WHERE id = ?");
            $update_stok->execute([$item['jumlah'], $item['id_produk']]);
        }

        // 3. Hapus Detail Transaksi
        $del_detail = $conn->prepare("DELETE FROM transaksi_detail WHERE id_transaksi = ?");
        $del_detail->execute([$id_trx]);

        // 4. Hapus Transaksi Utama
        $del_main = $conn->prepare("DELETE FROM transaksi WHERE id = ?");
        $del_main->execute([$id_trx]);

        // Selesai & Simpan Perubahan
        $conn->commit();
        
        header("Location: riwayat.php?status=success_delete");
        exit;

    } catch (Exception $e) {
        // Jika ada error, batalkan semua perubahan
        $conn->rollBack();
        die("Gagal membatalkan transaksi: " . $e->getMessage());
    }
} else {
    header("Location: riwayat.php");
    exit;
}
?>