<?php
session_start();

// Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

// --- AMBIL DATA (Sama seperti logic index.php) ---
$mulai = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-d');

// 1. Ringkasan Total
$sql_sales = "SELECT SUM(total_belanja) as total FROM transaksi WHERE DATE(tanggal) BETWEEN ? AND ?";
$stmt = $conn->prepare($sql_sales);
$stmt->execute([$mulai, $sampai]);
$total_penjualan = $stmt->fetchColumn() ?? 0;

$sql_in = "SELECT SUM(nominal) FROM arus_kas WHERE jenis = 'masuk' AND DATE(tanggal) BETWEEN ? AND ?";
$stmt = $conn->prepare($sql_in);
$stmt->execute([$mulai, $sampai]);
$pemasukan_lain = $stmt->fetchColumn() ?? 0;

$sql_out = "SELECT SUM(nominal) FROM arus_kas WHERE jenis = 'keluar' AND DATE(tanggal) BETWEEN ? AND ?";
$stmt = $conn->prepare($sql_out);
$stmt->execute([$mulai, $sampai]);
$total_pengeluaran = $stmt->fetchColumn() ?? 0;

$laba_bersih = ($total_penjualan + $pemasukan_lain) - $total_pengeluaran;

// 2. Data Harian untuk Tabel Detail
$details = [];
$period = new DatePeriod(
     new DateTime($mulai),
     new DateInterval('P1D'),
     (new DateTime($sampai))->modify('+1 day')
);

foreach ($period as $date) {
    $curr_date = $date->format('Y-m-d');
    
    // Omset
    $q1 = $conn->prepare("SELECT SUM(total_belanja) FROM transaksi WHERE DATE(tanggal) = ?");
    $q1->execute([$curr_date]);
    $inc = $q1->fetchColumn() ?? 0;
    
    // Kas Lain (Masuk)
    $q2 = $conn->prepare("SELECT SUM(nominal) FROM arus_kas WHERE jenis='masuk' AND DATE(tanggal) = ?");
    $q2->execute([$curr_date]);
    $other = $q2->fetchColumn() ?? 0;
    
    // Keluar
    $q3 = $conn->prepare("SELECT SUM(nominal) FROM arus_kas WHERE jenis='keluar' AND DATE(tanggal) = ?");
    $q3->execute([$curr_date]);
    $out = $q3->fetchColumn() ?? 0;
    
    // Masukkan ke array jika ada transaksi
    if($inc > 0 || $other > 0 || $out > 0) {
        $details[] = [
            'tanggal' => $date->format('d F Y'),
            'masuk' => $inc + $other,
            'keluar' => $out,
            'profit' => ($inc + $other) - $out
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan_Keuangan_<?= $mulai ?>_<?= $sampai ?></title>
    <style>
        /* RESET & BASE */
        body { font-family: 'Times New Roman', Times, serif; color: #333; line-height: 1.4; padding: 40px; }
        .container { max-width: 800px; margin: 0 auto; }
        
        /* HEADER / KOP SURAT */
        .header { text-align: center; border-bottom: 3px double #333; padding-bottom: 20px; margin-bottom: 30px; }
        .store-name { font-size: 24px; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 5px; }
        .store-address { font-size: 14px; color: #555; }
        .report-title { text-align: center; font-size: 18px; font-weight: bold; text-decoration: underline; margin-bottom: 5px; }
        .report-period { text-align: center; font-size: 14px; margin-bottom: 30px; color: #555; }

        /* SUMMARY BOX */
        .summary-box { 
            display: flex; justify-content: space-between; 
            margin-bottom: 30px; border: 1px solid #333; padding: 20px; 
        }
        .sum-item { flex: 1; text-align: center; }
        .sum-label { font-size: 12px; font-weight: bold; text-transform: uppercase; color: #666; display: block; margin-bottom: 5px; }
        .sum-value { font-size: 16px; font-weight: bold; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 13px; }
        th, td { border: 1px solid #999; padding: 8px 12px; }
        th { background: #eee; text-align: center; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }

        /* SIGNATURE */
        .signature-section { display: flex; justify-content: flex-end; margin-top: 50px; }
        .sign-box { text-align: center; width: 200px; }
        .sign-name { margin-top: 70px; font-weight: bold; border-bottom: 1px solid #333; display: inline-block; min-width: 150px; }

        /* BUTTONS (HIDDEN ON PRINT) */
        .no-print { margin-bottom: 30px; text-align: center; padding: 20px; background: #f4f4f4; border-bottom: 1px solid #ddd; }
        .btn { padding: 10px 20px; border-radius: 5px; text-decoration: none; font-weight: bold; cursor: pointer; border: none; font-size: 14px; }
        .btn-print { background: #27ae60; color: white; }
        .btn-back { background: #555; color: white; margin-right: 10px; }

        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .container { width: 100%; max-width: 100%; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <a href="index.php" class="btn btn-back">&larr; KEMBALI</a>
        <button onclick="window.print()" class="btn btn-print">🖨️ CETAK PDF / PRINT</button>
    </div>

    <div class="container">
        <div class="header">
            <div class="store-name">KASIR PRO EMERALD</div>
            <div class="store-address">
                Jl. Teknologi No. 88, Cyber City, Indonesia<br>
                Telp: 0812-3456-7890 | Email: admin@kasirpro.com
            </div>
        </div>

        <div class="report-title">LAPORAN KEUANGAN</div>
        <div class="report-period">
            Periode: <?= date('d F Y', strtotime($mulai)) ?> s/d <?= date('d F Y', strtotime($sampai)) ?>
        </div>

        <div class="summary-box">
            <div class="sum-item">
                <span class="sum-label">Total Pemasukan</span>
                <span class="sum-value" style="color: #27ae60;">
                    Rp <?= number_format($total_penjualan + $pemasukan_lain, 0, ',', '.') ?>
                </span>
            </div>
            <div class="sum-item">
                <span class="sum-label">Total Pengeluaran</span>
                <span class="sum-value" style="color: #c0392b;">
                    Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?>
                </span>
            </div>
            <div class="sum-item">
                <span class="sum-label">Laba Bersih</span>
                <span class="sum-value" style="color: #2980b9;">
                    Rp <?= number_format($laba_bersih, 0, ',', '.') ?>
                </span>
            </div>
        </div>

        <div style="margin-bottom: 10px; font-weight: bold; font-size: 14px;">Rincian Arus Kas Harian:</div>
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th>Tanggal</th>
                    <th>Uang Masuk (Omset + Lain)</th>
                    <th>Pengeluaran</th>
                    <th>Profit Harian</th>
                </tr>
            </thead>
            <tbody>
                <?php $no=1; foreach($details as $row): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= $row['tanggal'] ?></td>
                    <td class="text-right">Rp <?= number_format($row['masuk'], 0, ',', '.') ?></td>
                    <td class="text-right">Rp <?= number_format($row['keluar'], 0, ',', '.') ?></td>
                    <td class="text-right text-bold">Rp <?= number_format($row['profit'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>

                <?php if(empty($details)): ?>
                <tr>
                    <td colspan="5" class="text-center" style="padding: 20px;">Tidak ada data transaksi pada periode ini.</td>
                </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr style="background: #f9f9f9;">
                    <td colspan="2" class="text-bold text-center">TOTAL AKHIR</td>
                    <td class="text-right text-bold">Rp <?= number_format($total_penjualan + $pemasukan_lain, 0, ',', '.') ?></td>
                    <td class="text-right text-bold">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></td>
                    <td class="text-right text-bold" style="background: #eefdf3;">Rp <?= number_format($laba_bersih, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="signature-section">
            <div class="sign-box">
                <div><?= date('d F Y') ?></div>
                <div style="margin-bottom: 10px;">Dibuat Oleh,</div>
                <div class="sign-name"><?= strtoupper($_SESSION['username'] ?? 'Admin') ?></div>
            </div>
        </div>
    </div>

</body>
</html>