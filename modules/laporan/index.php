<?php
session_start();

// Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

// --- LOGIKA FILTER TANGGAL ---
// Default: Awal bulan ini sampai hari ini
$mulai = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-d');

// --- 1. HITUNG TOTAL (RINGKASAN) ---
// Penjualan Toko (Omset)
$sql_sales = "SELECT SUM(total_belanja) FROM transaksi WHERE DATE(tanggal) BETWEEN ? AND ?";
$stmt = $conn->prepare($sql_sales);
$stmt->execute([$mulai, $sampai]);
$total_penjualan = $stmt->fetchColumn() ?? 0;

// Pemasukan Lain (Kas Masuk)
$sql_in = "SELECT SUM(nominal) FROM arus_kas WHERE jenis = 'masuk' AND DATE(tanggal) BETWEEN ? AND ?";
$stmt = $conn->prepare($sql_in);
$stmt->execute([$mulai, $sampai]);
$pemasukan_lain = $stmt->fetchColumn() ?? 0;

// Pengeluaran (Kas Keluar)
$sql_out = "SELECT SUM(nominal) FROM arus_kas WHERE jenis = 'keluar' AND DATE(tanggal) BETWEEN ? AND ?";
$stmt = $conn->prepare($sql_out);
$stmt->execute([$mulai, $sampai]);
$total_pengeluaran = $stmt->fetchColumn() ?? 0;

// Laba Bersih
$total_pemasukan_gabungan = $total_penjualan + $pemasukan_lain;
$laba_bersih = $total_pemasukan_gabungan - $total_pengeluaran;

// --- 2. DATA HARIAN UNTUK CHART & TABEL ---
$chart_labels = [];
$chart_income = [];
$chart_expense = [];
$daily_data = []; // Untuk tabel rincian harian

$period = new DatePeriod(
     new DateTime($mulai),
     new DateInterval('P1D'),
     (new DateTime($sampai))->modify('+1 day')
);

foreach ($period as $date) {
    $curr_date = $date->format('Y-m-d');
    $label_date = $date->format('d M');
    
    // Omset hari itu
    $q1 = $conn->prepare("SELECT SUM(total_belanja) FROM transaksi WHERE DATE(tanggal) = ?");
    $q1->execute([$curr_date]);
    $sales = $q1->fetchColumn() ?? 0;
    
    // Kas Masuk Lain hari itu
    $q2 = $conn->prepare("SELECT SUM(nominal) FROM arus_kas WHERE jenis='masuk' AND DATE(tanggal) = ?");
    $q2->execute([$curr_date]);
    $other_in = $q2->fetchColumn() ?? 0;
    
    // Pengeluaran hari itu
    $q3 = $conn->prepare("SELECT SUM(nominal) FROM arus_kas WHERE jenis='keluar' AND DATE(tanggal) = ?");
    $q3->execute([$curr_date]);
    $expense = $q3->fetchColumn() ?? 0;
    
    $total_in = $sales + $other_in;
    
    // Masukkan ke array Chart
    $chart_labels[] = $label_date;
    $chart_income[] = $total_in;
    $chart_expense[] = $expense;

    // Masukkan ke array Tabel (Hanya jika ada transaksi)
    if($total_in > 0 || $expense > 0) {
        $daily_data[] = [
            'tanggal' => $date->format('d F Y'),
            'omset' => $sales,
            'lain' => $other_in,
            'keluar' => $expense,
            'bersih' => $total_in - $expense
        ];
    }
}

// Balik urutan array harian agar tanggal terbaru di atas (untuk tabel)
$daily_data = array_reverse($daily_data);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    :root {
        --primary: #27ae60;
        --secondary: #2ecc71;
        --danger: #e74c3c;
        --dark: #2c3e50;
        --light: #ecf0f1;
    }

    /* CONTAINER & ANIMASI */
    .report-container {
        max-width: 1200px;
        margin: 0 auto;
        animation: fadeIn 0.5s ease-out;
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    /* HEADER CONTROLS */
    .controls-bar {
        background: white;
        padding: 20px;
        border-radius: 16px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.03);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 25px;
    }

    .filter-form {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #f8fafc;
        padding: 8px 15px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }

    .input-date {
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 13px;
        color: #334155;
        outline: none;
    }

    .btn-filter {
        background: var(--primary); color: white; border: none;
        padding: 7px 15px; border-radius: 6px; cursor: pointer;
        transition: 0.3s;
    }
    .btn-filter:hover { background: #219150; }

    .btn-print {
        background: #34495e; color: white; text-decoration: none;
        padding: 10px 20px; border-radius: 10px; font-weight: 600;
        display: inline-flex; align-items: center; gap: 8px;
        transition: 0.3s;
    }
    .btn-print:hover { background: #2c3e50; transform: translateY(-2px); }

    /* SUMMARY CARDS */
    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 20px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.04);
        border: 1px solid rgba(0,0,0,0.02);
        transition: transform 0.3s;
    }
    .stat-card:hover { transform: translateY(-5px); }
    
    .sc-label { font-size: 12px; font-weight: 700; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.5px; }
    .sc-value { font-size: 26px; font-weight: 800; margin: 5px 0; color: #1e293b; }
    .sc-icon { position: absolute; right: 20px; top: 20px; font-size: 45px; opacity: 0.1; }

    .border-l-success { border-left: 5px solid var(--primary); }
    .border-l-danger { border-left: 5px solid var(--danger); }
    .border-l-info { border-left: 5px solid #3498db; }

    /* CHART SECTION */
    .chart-box {
        background: white;
        padding: 25px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.04);
        margin-bottom: 30px;
    }

    /* TABLE SECTION */
    .table-box {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.04);
        overflow: hidden;
    }
    .tb-header { padding: 20px 25px; border-bottom: 1px solid #f1f5f9; font-weight: 700; color: #334155; }
    
    .custom-table { width: 100%; border-collapse: collapse; }
    .custom-table th { background: #f8fafc; text-align: left; padding: 15px 25px; font-size: 12px; color: #64748b; text-transform: uppercase; }
    .custom-table td { padding: 15px 25px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #334155; }
    .custom-table tr:last-child td { border-bottom: none; }
    .custom-table tr:hover { background: #fcfcfc; }

    .text-success { color: var(--primary); font-weight: bold; }
    .text-danger { color: var(--danger); font-weight: bold; }
    
    @media (max-width: 768px) {
        .controls-bar { flex-direction: column; align-items: stretch; }
        .filter-form { flex-direction: column; }
    }
</style>

<div class="report-container">

    <div class="controls-bar">
        <div>
            <h2 style="margin:0; color:#1e293b;">📊 Laporan Keuangan</h2>
            <p style="margin:5px 0 0; color:#64748b; font-size:14px;">Ringkasan performa bisnis Anda</p>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <form method="GET" class="filter-form">
                <small style="color:#64748b; font-weight:bold;">Periode:</small>
                <input type="date" name="mulai" class="input-date" value="<?= $mulai ?>">
                <span style="color:#cbd5e1;">—</span>
                <input type="date" name="sampai" class="input-date" value="<?= $sampai ?>">
                <button type="submit" class="btn-filter"><i class="fas fa-search"></i></button>
            </form>

            <a href="cetak.php?mulai=<?= $mulai ?>&sampai=<?= $sampai ?>" target="_blank" class="btn-print">
                <i class="fas fa-file-pdf"></i> Cetak PDF Formal
            </a>
        </div>
    </div>

    <div class="summary-grid">
        <div class="stat-card border-l-success">
            <div class="sc-label">Total Pemasukan</div>
            <div class="sc-value text-success">Rp <?= number_format($total_pemasukan_gabungan, 0, ',', '.') ?></div>
            <small style="color:#94a3b8;">Penjualan Toko + Kas Masuk</small>
            <i class="fas fa-coins sc-icon text-success"></i>
        </div>

        <div class="stat-card border-l-danger">
            <div class="sc-label">Total Pengeluaran</div>
            <div class="sc-value text-danger">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></div>
            <small style="color:#94a3b8;">Biaya Operasional & Belanja</small>
            <i class="fas fa-wallet sc-icon text-danger"></i>
        </div>

        <div class="stat-card border-l-info">
            <div class="sc-label">Laba Bersih (Net)</div>
            <div class="sc-value" style="color: #3498db;">Rp <?= number_format($laba_bersih, 0, ',', '.') ?></div>
            <small style="color:#94a3b8;">Keuntungan Periode Ini</small>
            <i class="fas fa-chart-line sc-icon" style="color:#3498db;"></i>
        </div>
    </div>

    <div class="chart-box">
        <h4 style="margin:0 0 20px 0; color:#334155;">📈 Grafik Arus Kas Harian</h4>
        <div style="height: 350px;">
            <canvas id="financeChart"></canvas>
        </div>
    </div>

    <div class="table-box">
        <div class="tb-header">📋 Rincian Transaksi Harian</div>
        <div style="overflow-x: auto;">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th style="text-align:right;">(+) Omset Toko</th>
                        <th style="text-align:right;">(+) Kas Lain</th>
                        <th style="text-align:right; color:#e74c3c;">(-) Pengeluaran</th>
                        <th style="text-align:right; font-weight:bold;">= Laba Harian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($daily_data as $row): ?>
                    <tr>
                        <td style="font-weight:600;"><?= $row['tanggal'] ?></td>
                        <td style="text-align:right;">Rp <?= number_format($row['omset'], 0, ',', '.') ?></td>
                        <td style="text-align:right; color:#3498db;">Rp <?= number_format($row['lain'], 0, ',', '.') ?></td>
                        <td style="text-align:right; color:#e74c3c;">Rp <?= number_format($row['keluar'], 0, ',', '.') ?></td>
                        <td style="text-align:right; font-weight:800; color: <?= $row['bersih'] >= 0 ? '#27ae60' : '#e74c3c' ?>">
                            Rp <?= number_format($row['bersih'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if(empty($daily_data)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:30px; color:#cbd5e1;">
                            Tidak ada aktivitas transaksi pada periode ini.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    const ctx = document.getElementById('financeChart').getContext('2d');
    
    // Gradient Warna
    let gradientIncome = ctx.createLinearGradient(0, 0, 0, 400);
    gradientIncome.addColorStop(0, 'rgba(39, 174, 96, 0.4)');
    gradientIncome.addColorStop(1, 'rgba(39, 174, 96, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: <?= json_encode($chart_income) ?>,
                    borderColor: '#27ae60',
                    backgroundColor: gradientIncome,
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Pengeluaran',
                    data: <?= json_encode($chart_expense) ?>,
                    borderColor: '#e74c3c',
                    backgroundColor: 'rgba(231, 76, 60, 0.0)',
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.4,
                    borderDash: [5, 5],
                    fill: false
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) { label += ': '; }
                            label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(context.raw);
                            return label;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { borderDash: [4, 4], color: '#f1f5f9' },
                    ticks: {
                        callback: function(value) {
                            if(value >= 1000000) return 'Rp ' + (value/1000000) + 'jt';
                            if(value >= 1000) return 'Rp ' + (value/1000) + 'rb';
                            return value;
                        }
                    }
                },
                x: { grid: { display: false } }
            }
        }
    });
</script>

<?php include '../../includes/footer.php'; ?>