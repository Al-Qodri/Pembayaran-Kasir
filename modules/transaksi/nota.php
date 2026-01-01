<?php
session_start();

// 1. Proteksi Halaman
if (!isset($_SESSION['user_id'])) {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

require_once '../../config/database.php';

// 2. Validasi ID Transaksi
if (!isset($_GET['id'])) {
    die("ID Transaksi tidak ditemukan.");
}

$id = $_GET['id'];

try {
    // Ambil Data Transaksi Utama (Termasuk kolom diskon)
    $stmt = $conn->prepare("SELECT t.*, u.username FROM transaksi t JOIN users u ON t.kasir_id = u.id WHERE t.id = ?");
    $stmt->execute([$id]);
    $trx = $stmt->fetch();

    if (!$trx) {
        die("Data transaksi tidak ditemukan.");
    }

    // Ambil Detail Barang (TAMBAHKAN p.satuan DI SELECT)
    $stmt_detail = $conn->prepare("SELECT d.*, p.nama_produk, p.satuan 
                                   FROM transaksi_detail d 
                                   JOIN produk p ON d.id_produk = p.id 
                                   WHERE d.id_transaksi = ?");
    $stmt_detail->execute([$id]);
    $items = $stmt_detail->fetchAll();

} catch (PDOException $e) {
    die("Kesalahan Database: " . $e->getMessage());
}

// Logika Tipe Nota
$diskon_manual = $trx['diskon'];
$is_eceran_diskon = ($diskon_manual > 0); // Jika ada diskon manual, anggap mode Eceran Khusus
$total_kotor = $trx['total_belanja'] + $diskon_manual; // Total sebelum diskon
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk #<?= str_pad($trx['id'], 5, '0', STR_PAD_LEFT) ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inconsolata:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* --- RESET CSS --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: #e0e0e0;
            font-family: 'Inconsolata', 'Courier New', monospace;
            font-size: 12px;
            color: #000;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 20px;
        }

        /* --- WRAPPER KERTAS (Lebar Thermal 58mm/80mm Aman) --- */
        .nota-wrapper {
            background: #fff;
            width: 320px;
            padding: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin-bottom: 20px;
            position: relative;
        }

        /* --- BUTTONS --- */
        .no-print {
            width: 320px;
            display: flex; gap: 10px; margin-bottom: 15px;
        }
        .btn {
            flex: 1; padding: 10px; border: none; border-radius: 5px; cursor: pointer;
            font-family: sans-serif; font-weight: bold; font-size: 13px; text-decoration: none; text-align: center;
        }
        .btn-back { background: #333; color: white; }
        .btn-print { background: #27ae60; color: white; }
        .btn:hover { opacity: 0.9; }

        /* --- TYPOGRAPHY --- */
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: 700; }
        
        .header { margin-bottom: 10px; border-bottom: 2px dashed #000; padding-bottom: 10px; }
        .store-name { font-size: 18px; margin-bottom: 5px; text-transform: uppercase; font-weight: 900; letter-spacing: 1px; }
        .store-addr { font-size: 11px; line-height: 1.3; }
        
        /* Garis Putus-putus */
        .line { border-bottom: 1px dashed #000; margin: 8px 0; }

        .meta-table { width: 100%; margin-bottom: 5px; font-size: 11px; }
        .meta-table td { padding: 1px 0; vertical-align: top; }

        /* TABEL BARANG */
        .item-table { width: 100%; margin-top: 5px; }
        .item-row td { padding-top: 5px; }
        .col-item { width: 100%; font-weight: bold; }
        .col-qty { padding-left: 10px; white-space: nowrap; font-size: 11px; }
        .col-price { text-align: center; white-space: nowrap; }
        .col-total { text-align: right; white-space: nowrap; }

        /* --- STYLE KHUSUS NOTA ECERAN (DISKON) --- */
        .diskon-container {
            margin: 10px 0;
            border: 2px solid #000;
            padding: 8px;
            text-align: center;
        }
        .diskon-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; }
        .diskon-value { font-size: 16px; font-weight: 900; margin-top: 2px; }

        /* TOTAL SECTION */
        .summary-table { width: 100%; margin-top: 5px; }
        .summary-table td { padding: 2px 0; }
        .grand-total { font-size: 16px; font-weight: 900; }

        .footer { margin-top: 15px; font-size: 10px; text-align: center; }

        /* --- PRINT SETTINGS --- */
        @media print {
            body { background: none; padding: 0; }
            .no-print { display: none; }
            .nota-wrapper { box-shadow: none; margin: 0; width: 100%; padding: 0; }
            * { color: #000 !important; }
            .diskon-container { border: 2px solid #000 !important; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <a href="index.php" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> KEMBALI
        </a>
        <button onclick="window.print()" class="btn btn-print">
            <i class="fas fa-print"></i> CETAK
        </button>
    </div>

    <div class="nota-wrapper">
        
        <div class="header text-center">
            <div class="store-name">TOKO GLOBAL COM</div>
            <div class="store-addr">Jl. Raya No. 123, Pusat Kota</div>
            <div class="store-addr">Telp: 0812-3456-7890</div>
        </div>

        <table class="meta-table">
            <tr>
                <td width="30%">Faktur</td>
                <td>: #<?= str_pad($trx['id'], 6, '0', STR_PAD_LEFT) ?></td>
            </tr>
            <tr>
                <td>Kasir</td>
                <td>: <?= strtoupper($trx['username']) ?></td>
            </tr>
            <tr>
                <td>Waktu</td>
                <td>: <?= date('d/m/y H:i', strtotime($trx['tanggal'])) ?></td>
            </tr>
            <tr>
                <td>Tipe</td>
                <td>: <?= $is_eceran_diskon ? 'ECERAN (DISC)' : 'REGULER / GROSIR' ?></td>
            </tr>
        </table>

        <div class="line"></div>

        <table class="item-table">
            <?php foreach($items as $item): 
                // Default satuan jika kosong (Untuk antisipasi data lama)
                $satuan = !empty($item['satuan']) ? $item['satuan'] : 'PCS';
            ?>
            <tr class="item-row">
                <td colspan="3" class="col-item"><?= strtoupper($item['nama_produk']) ?></td>
            </tr>
            <tr>
                <td class="col-qty">
                    <?= $item['jumlah'] ?> <?= $satuan ?> x
                </td>
                <td class="col-price">
                    <?= number_format($item['harga_satuan'], 0, ',', '.') ?>
                </td>
                <td class="col-total">
                    <?= number_format($item['subtotal'], 0, ',', '.') ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <div class="line"></div>

        <?php if($is_eceran_diskon): ?>
            <table class="summary-table">
                <tr>
                    <td class="text-right">Subtotal :</td>
                    <td class="text-right">Rp <?= number_format($total_kotor, 0, ',', '.') ?></td>
                </tr>
            </table>

            <div class="diskon-container">
                <div class="diskon-label">*** POTONGAN HARGA ***</div>
                <div class="diskon-value">- Rp <?= number_format($diskon_manual, 0, ',', '.') ?></div>
            </div>

            <table class="summary-table">
                <tr>
                    <td class="text-right bold">TOTAL AKHIR :</td>
                    <td class="text-right grand-total">Rp <?= number_format($trx['total_belanja'], 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td class="text-right">Bayar Tunai :</td>
                    <td class="text-right bold">Rp <?= number_format($trx['bayar'], 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td class="text-right">Kembalian :</td>
                    <td class="text-right bold">Rp <?= number_format($trx['kembalian'], 0, ',', '.') ?></td>
                </tr>
            </table>

        <?php else: ?>
            <table class="summary-table">
                <tr>
                    <td class="text-right bold" style="font-size:14px;">TOTAL TAGIHAN :</td>
                    <td class="text-right grand-total">
                        Rp <?= number_format($trx['total_belanja'], 0, ',', '.') ?>
                    </td>
                </tr>
                <tr>
                    <td class="text-right">Bayar :</td>
                    <td class="text-right">
                        Rp <?= number_format($trx['bayar'], 0, ',', '.') ?>
                    </td>
                </tr>
                <tr>
                    <td class="text-right">Kembali :</td>
                    <td class="text-right">
                        Rp <?= number_format($trx['kembalian'], 0, ',', '.') ?>
                    </td>
                </tr>
            </table>
        <?php endif; ?>

        <div class="line"></div>

        <div class="footer">
            <div class="bold">TERIMA KASIH</div>
            <div style="margin-top:5px;">Barang yang sudah dibeli tidak dapat ditukar/dikembalikan</div>
            <br>
            <i>Powered by Kasir Pro</i>
        </div>

    </div>

    <script>
        // Auto print (Opsional)
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>